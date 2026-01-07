<?php
class DangkyController
{
    private $orderModel;
    private $cartModel;

    public function __construct() {
        $this->orderModel = new Order();
        $this->cartModel  = new Cart();
    }

    public function vnpay_payment() {
        if (!isset($_SESSION['order_id']) || !isset($_SESSION['total_payment'])) {
            header("Location: index.php");
            exit;
        }

        $orderId = (string)$_SESSION['order_id'];
        $total   = (int)preg_replace('/\D/', '', $_SESSION['total_payment']); 

        date_default_timezone_set('Asia/Ho_Chi_Minh');

        // ===== CẤU HÌNH THEO EMAIL VNPAY GỬI CHO BẠN =====
        $vnp_Url         = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
        $vnp_TmnCode     = "51QXKI0A"; // Lấy từ email
        $vnp_HashSecret  = "ZSRGUN19A6REL9QY0BVUF84DYJ2XFQIX"; // Lấy từ email mới nhất
        $vnp_Returnurl   =  "http://localhost/dacn/index.php?act=vnpay_return";

        $vnp_Params = array(
            "vnp_Version"    => "2.1.0",
            "vnp_Command"    => "pay",
            "vnp_TmnCode"    => $vnp_TmnCode,
            "vnp_Amount"     => $total * 100,
            "vnp_CurrCode"   => "VND",
            "vnp_TxnRef"     => $orderId,
            "vnp_OrderInfo"  => "Thanh toan don hang " . $orderId,
            "vnp_OrderType"  => "billpayment",
            "vnp_Locale"     => "vn",
            "vnp_ReturnUrl"  => $vnp_Returnurl,
            "vnp_IpAddr"     => $_SERVER['REMOTE_ADDR'],
            "vnp_CreateDate" => date('YmdHis')
        );

        // 1. Sắp xếp dữ liệu theo Alphabet (Bắt buộc)
        ksort($vnp_Params);

        // 2. Tạo chuỗi Hash và Query (Phải urlencode cả hai để tránh lỗi Sai chữ ký)
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($vnp_Params as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
                $query .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $query .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }

        // 3. Tạo SecureHash (SHA512)
        $vnp_SecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
        $paymentUrl = $vnp_Url . "?" . $query . "&vnp_SecureHash=" . $vnp_SecureHash;

        header("Location: " . $paymentUrl);
        exit;
    }

    public function vnpay_return() {
        if (!isset($_GET['vnp_ResponseCode'])) {
            header('Location: index.php');
            exit;
        }

        if ($_GET['vnp_ResponseCode'] === '00') {
            $orderId = $_GET['vnp_TxnRef'];
            $this->orderModel->updatePaymentStatus($orderId, 'Đã thanh toán');

            if (isset($_SESSION['user']['id'])) {
                $cart = $this->cartModel->getCartByUserId($_SESSION['user']['id']);
                if ($cart) $this->cartModel->clearCart($cart->id);
            }

            unset($_SESSION['order_id'], $_SESSION['total_payment']);
            $_SESSION['success'] = "Thanh toán thành công!";
            header('Location: index.php?act=myOrders');
        } else {
            $_SESSION['error'] = "Thanh toán thất bại. Mã lỗi: " . $_GET['vnp_ResponseCode'];
            header('Location: index.php?act=cart');
        }
        exit;
    }
}