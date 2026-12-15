<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Models\HoaDon;
use App\Repositories\{HoaDonRepository, SanPhamRepository, KhuyenMaiRepository, NguoiDungRepository};

/** UC07 – Thanh toán, lập hóa đơn. */
class BillingService
{
    const METHODS = ['TienMat' => 'Tiền mặt', 'ChuyenKhoan' => 'Chuyển khoản', 'The' => 'Thẻ', 'ViDienTu' => 'Ví điện tử'];

    private HoaDonRepository $hd;
    private SanPhamRepository $sp;
    private KhuyenMaiRepository $km;
    private NguoiDungRepository $users;

    public function __construct(private ?PaymentGateway $gateway = null)
    {
        $this->hd = new HoaDonRepository();
        $this->sp = new SanPhamRepository();
        $this->km = new KhuyenMaiRepository();
        $this->users = new NguoiDungRepository();
        $this->gateway ??= new SimulatedPaymentGateway();
    }

    public function find(int $id): ?HoaDon { return $this->hd->find($id); }
    public function lines(int $id): array { return $this->hd->lines($id); }
    public function payments(int $id): array { return $this->hd->payments($id); }
    public function pending(): array { return $this->hd->pending(); }
    public function paidToday(): array { return $this->hd->paidOn(date('Y-m-d')); }
    public function forCustomer(int $kh): array { return $this->hd->forCustomer($kh); }
    public function products(): array { return $this->sp->all(); }
    public function findByLich(int $lich): ?HoaDon { return $this->hd->findByLich($lich); }

    private function open(int $hdId): HoaDon
    {
        $h = $this->hd->find($hdId);
        if (!$h) throw new BusinessException('Không tìm thấy hóa đơn.');
        if ($h->daThanhToan()) throw new BusinessException('Hóa đơn đã thanh toán, không thể chỉnh sửa.');
        return $h;
    }

    /** Tính lại tổng tiền theo mã khuyến mãi đang áp dụng. */
    private function recalc(int $hdId): void
    {
        $h = $this->hd->find($hdId);
        $sub = $this->hd->subtotal($hdId);
        $discount = 0;
        $code = $h->maKM;
        if ($code) {
            $km = $this->km->find($code);
            if ($km && $km->hieuLuc()) $discount = (int)floor($sub * (int)$km->phanTramGiam / 100);
            else $code = null;
        }
        $this->hd->setTotals($hdId, $code, $discount, $sub - $discount);
    }

    /** UC07 bước 2: thêm sản phẩm mua kèm. */
    public function addProduct(int $hdId, int $spId, int $qty): void
    {
        $this->open($hdId);
        if ($qty < 1) throw new BusinessException('Số lượng phải lớn hơn 0.');
        $p = $this->sp->find($spId);
        if (!$p) throw new BusinessException('Sản phẩm không tồn tại.');
        $line = $this->hd->productLine($hdId, $spId);
        $want = $qty + ($line ? (int)$line->soLuong : 0);
        if ($want > (int)$p->soLuongTon) throw new BusinessException('Sản phẩm "' . $p->tenSP . '" chỉ còn ' . $p->soLuongTon . ' trong kho.');
        $this->hd->transaction(function () use ($hdId, $p, $line, $want, $qty) {
            if ($line) $this->hd->setLineQty((int)$line->maCT, $want);
            else $this->hd->addProductLine($hdId, (int)$p->maSP, $qty, (int)$p->giaBan);
            $this->recalc($hdId);
        });
    }

    public function removeLine(int $hdId, int $ctId): void
    {
        $this->open($hdId);
        $this->hd->deleteLine($ctId, $hdId);
        $this->recalc($hdId);
    }

    /** UC07 luồng thay thế 3a: nhập mã khuyến mãi. */
    public function applyPromo(int $hdId, string $code): void
    {
        $this->open($hdId);
        $code = trim($code);
        if ($code === '') throw new BusinessException('Vui lòng nhập mã khuyến mãi.');
        $km = $this->km->find($code);
        if (!$km) throw new BusinessException('Mã khuyến mãi không tồn tại.');
        if (!$km->hieuLuc()) throw new BusinessException('Mã khuyến mãi đã hết hạn hoặc chưa đến thời gian áp dụng.');
        $h = $this->hd->find($hdId);
        $sub = $this->hd->subtotal($hdId);
        $disc = (int)floor($sub * (int)$km->phanTramGiam / 100);
        $this->hd->setTotals($hdId, $km->maKM, $disc, $sub - $disc);
    }

    public function clearPromo(int $hdId): void
    {
        $this->open($hdId);
        $this->hd->setTotals($hdId, null, 0, $this->hd->subtotal($hdId));
    }

    /**
     * Thu tiền. Thất bại giao dịch: giữ "Chờ thanh toán" để chọn lại phương thức.
     * Thành công: trừ tồn kho, cộng điểm, hóa đơn "Đã thanh toán" (hoa hồng tính ở báo cáo).
     */
    public function pay(int $hdId, string $method, string $reference = ''): void
    {
        $h = $this->open($hdId);
        if (!isset(self::METHODS[$method])) throw new BusinessException('Phương thức thanh toán không hợp lệ.');
        $this->recalc($hdId);
        $h = $this->hd->find($hdId);
        $total = (int)$h->tongTien;
        $now = date('Y-m-d H:i:s');

        $ok = true;
        if ($method !== 'TienMat') {
            try { $this->gateway->charge($method, $total, $reference); }
            catch (\Throwable $e) {
                $this->hd->addPayment($hdId, $total, $method, $now, 'ThatBai');
                throw new BusinessException('Giao dịch thất bại: ' . $e->getMessage() . ' Hóa đơn vẫn ở trạng thái chờ thanh toán, hãy chọn lại phương thức.');
            }
        }

        $this->hd->transaction(function () use ($hdId, $h, $method, $total, $now) {
            foreach ($this->hd->lines($hdId) as $c) {
                if ($c->maSP) {
                    $p = $this->sp->find((int)$c->maSP);
                    if (!$p || (int)$p->soLuongTon < (int)$c->soLuong) throw new BusinessException('Kho không đủ "' . ($p->tenSP ?? 'sản phẩm') . '" để xuất.');
                    $this->sp->changeStock((int)$c->maSP, -(int)$c->soLuong);
                }
            }
            $this->hd->addPayment($hdId, $total, $method, $now, 'ThanhCong');
            $this->hd->markPaid($hdId, $now);
            $pts = intdiv($total, (int)config('rules.points_per_vnd'));
            if ($pts > 0) $this->users->addPoints((int)$h->maKH, $pts);
        });
    }
}

interface PaymentGateway
{
    /** @throws \RuntimeException khi giao dịch thất bại */
    public function charge(string $method, int $amount, string $reference): void;
}

/** Cổng thanh toán giả lập: thất bại nếu mã giao dịch trống hoặc là "FAIL". */
class SimulatedPaymentGateway implements PaymentGateway
{
    public function charge(string $method, int $amount, string $reference): void
    {
        if (trim($reference) === '' || strtoupper(trim($reference)) === 'FAIL') {
            throw new \RuntimeException('Cổng thanh toán từ chối giao dịch.');
        }
    }
}
