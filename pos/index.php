<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin', 'cashier']);

$shift = get_open_shift_for_user($user['id']);
$pdo = db();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
$products = $pdo->query(
    'SELECT p.id, p.barcode, p.sku, p.name, p.unit, p.selling_price, p.stock_qty, p.category_id, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.name ASC'
)->fetchAll();

$pageTitle = 'Bán hàng tại quầy (POS)';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!$shift): ?>
<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card card-stat bg-white text-center p-4">
            <div class="display-4 text-warning mb-2"><i class="bi bi-lock"></i></div>
            <h4 class="fw-bold">Bạn chưa mở ca bán hàng</h4>
            <p class="text-muted">Vui lòng chọn quầy và nhập tiền đầu ca để bắt đầu lập hóa đơn.</p>
            <div>
                <a href="/shifts/open.php" class="btn btn-success px-4">
                    <i class="bi bi-unlock"></i> Mở ca ngay
                </a>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; exit; endif; ?>

<div class="row g-3">
    <!-- Cột trái: Quét mã vạch & Danh sách sản phẩm -->
    <div class="col-lg-7">
        <div class="card card-stat bg-white mb-3">
            <div class="card-body">
                <div class="row g-2 align-items-center">
                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" id="barcodeInput" class="form-control form-control-lg"
                                   placeholder="Quét mã vạch hoặc gõ tên / mã SKU..." autofocus>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <select id="categoryFilter" class="form-select form-select-lg">
                            <option value="0">Tất cả danh mục</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-text mt-1">Mẹo: Quét mã vạch (hoặc nhập đúng mã vạch rồi nhấn Enter) để thêm nhanh vào giỏ hàng.</div>
            </div>
        </div>

        <div class="row g-2" id="productGrid" style="max-height: 70vh; overflow-y: auto;">
            <!-- Render bằng JS -->
        </div>
    </div>

    <!-- Cột phải: Giỏ hàng & Thanh toán -->
    <div class="col-lg-5">
        <div class="card card-stat bg-white">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-cart3 text-primary"></i> Hóa đơn hiện tại</span>
                <span class="badge bg-success"><?= e($shift['counter_code']) ?> - <?= e($shift['counter_name']) ?></span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 38vh; overflow-y: auto;">
                    <table class="table table-sm pos-cart-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-center" style="width: 110px;">SL</th>
                                <th class="text-end">Thành tiền</th>
                                <th style="width: 36px;"></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody">
                            <tr><td colspan="4" class="text-center text-muted py-4">Chưa có sản phẩm nào trong giỏ.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <form method="post" action="/pos/checkout.php" id="checkoutForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cart_json" id="cartJsonInput">

                    <div class="d-flex justify-content-between mb-1 small">
                        <span>Tạm tính:</span>
                        <span class="fw-semibold" id="subtotalDisplay">0 đ</span>
                    </div>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-6 small">Giảm giá (VNĐ):</div>
                        <div class="col-6">
                            <input type="number" name="discount_amount" id="discountInput" class="form-control form-control-sm text-end" min="0" step="1000" value="0">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between fs-5 fw-bold text-primary border-top pt-2 mb-3">
                        <span>KHÁCH PHẢI TRẢ:</span>
                        <span id="finalTotalDisplay">0 đ</span>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Hình thức thanh toán</label>
                            <select name="payment_method" id="paymentMethod" class="form-select form-select-sm">
                                <option value="cash">Tiền mặt</option>
                                <option value="transfer">Chuyển khoản</option>
                                <option value="card">Thẻ / QR</option>
                            </select>
                        </div>
                        <div class="col-6" id="receivedGroup">
                            <label class="form-label small mb-1">Tiền khách đưa</label>
                            <input type="number" name="amount_received" id="amountReceived" class="form-control form-control-sm text-end" min="0" step="1000" value="0">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between small mb-3" id="changeRow">
                        <span>Tiền thối lại:</span>
                        <span class="fw-bold text-success" id="changeDisplay">0 đ</span>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" id="clearCartBtn" class="btn btn-outline-danger w-25">
                            <i class="bi bi-trash"></i> Xóa
                        </button>
                        <button type="submit" id="payBtn" class="btn btn-primary w-75 fw-bold py-2" disabled>
                            <i class="bi bi-check2-circle"></i> THANH TOÁN &amp; IN PHIẾU
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const ALL_PRODUCTS = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
let cart = [];

const barcodeInput = document.getElementById('barcodeInput');
const categoryFilter = document.getElementById('categoryFilter');
const productGrid = document.getElementById('productGrid');
const cartBody = document.getElementById('cartBody');
const discountInput = document.getElementById('discountInput');
const paymentMethod = document.getElementById('paymentMethod');
const amountReceived = document.getElementById('amountReceived');
const receivedGroup = document.getElementById('receivedGroup');
const changeRow = document.getElementById('changeRow');
const payBtn = document.getElementById('payBtn');

function fmtVnd(n) {
    return Math.round(n).toLocaleString('vi-VN') + ' đ';
}

function renderProducts() {
    const q = barcodeInput.value.trim().toLowerCase();
    const catId = parseInt(categoryFilter.value, 10);

    const filtered = ALL_PRODUCTS.filter(p => {
        if (catId > 0 && parseInt(p.category_id, 10) !== catId) return false;
        if (q === '') return true;
        return p.name.toLowerCase().includes(q)
            || p.barcode.toLowerCase().includes(q)
            || p.sku.toLowerCase().includes(q);
    });

    if (filtered.length === 0) {
        productGrid.innerHTML = '<div class="col-12 text-center text-muted py-5">Không tìm thấy sản phẩm phù hợp.</div>';
        return;
    }

    productGrid.innerHTML = filtered.map(p => {
        const out = parseInt(p.stock_qty, 10) <= 0;
        return `
        <div class="col-6 col-md-4">
            <div class="card pos-product-card h-100 ${out ? 'out-of-stock' : ''}" onclick="${out ? '' : `addToCart(${p.id})`}">
                <div class="card-body p-2 d-flex flex-column justify-content-between">
                    <div>
                        <div class="small text-muted">${p.sku} &bull; Tồn: <strong class="${out ? 'text-danger' : 'text-dark'}">${p.stock_qty}</strong> ${p.unit}</div>
                        <div class="fw-semibold small mt-1">${p.name}</div>
                    </div>
                    <div class="text-primary fw-bold mt-2">${fmtVnd(p.selling_price)}</div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function addToCart(productId) {
    const product = ALL_PRODUCTS.find(p => parseInt(p.id, 10) === parseInt(productId, 10));
    if (!product || parseInt(product.stock_qty, 10) <= 0) return;

    const existing = cart.find(c => c.id === product.id);
    if (existing) {
        if (existing.qty + 1 > parseInt(product.stock_qty, 10)) {
            alert('Vượt quá số lượng tồn kho (' + product.stock_qty + ')!');
            return;
        }
        existing.qty += 1;
    } else {
        cart.push({
            id: product.id,
            name: product.name,
            unit: product.unit,
            price: parseFloat(product.selling_price),
            maxStock: parseInt(product.stock_qty, 10),
            qty: 1
        });
    }
    renderCart();
}

function updateQty(id, delta) {
    const idx = cart.findIndex(c => c.id === id);
    if (idx === -1) return;
    const item = cart[idx];
    const nextQty = item.qty + delta;
    if (nextQty <= 0) {
        cart.splice(idx, 1);
    } else if (nextQty > item.maxStock) {
        alert('Chỉ còn ' + item.maxStock + ' sản phẩm trong kho!');
        return;
    } else {
        item.qty = nextQty;
    }
    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(c => c.id !== id);
    renderCart();
}

function renderCart() {
    if (cart.length === 0) {
        cartBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Chưa có sản phẩm nào trong giỏ.</td></tr>';
        payBtn.disabled = true;
    } else {
        cartBody.innerHTML = cart.map(item => `
            <tr>
                <td>
                    <div class="fw-semibold small">${item.name}</div>
                    <div class="text-muted small">${fmtVnd(item.price)} / ${item.unit}</div>
                </td>
                <td class="text-center">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" onclick="updateQty(${item.id}, -1)">-</button>
                        <span class="btn btn-light disabled fw-bold px-2">${item.qty}</span>
                        <button type="button" class="btn btn-outline-secondary" onclick="updateQty(${item.id}, 1)">+</button>
                    </div>
                </td>
                <td class="text-end fw-semibold small">${fmtVnd(item.price * item.qty)}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeFromCart(${item.id})">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </td>
            </tr>
        `).join('');
        payBtn.disabled = false;
    }
    recalcTotals();
}

function recalcTotals() {
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    let discount = parseFloat(discountInput.value || 0);
    if (discount < 0) discount = 0;
    if (discount > subtotal) discount = subtotal;

    const finalTotal = subtotal - discount;
    document.getElementById('subtotalDisplay').textContent = fmtVnd(subtotal);
    document.getElementById('finalTotalDisplay').textContent = fmtVnd(finalTotal);
    document.getElementById('cartJsonInput').value = JSON.stringify(cart.map(c => ({ id: c.id, qty: c.qty })));

    if (paymentMethod.value === 'cash') {
        receivedGroup.style.display = '';
        changeRow.style.display = '';
        if (parseFloat(amountReceived.value || 0) < finalTotal && cart.length > 0) {
            // gợi ý tiền khách đưa bằng tổng tiền nếu đang = 0
            if (parseFloat(amountReceived.value || 0) === 0) {
                amountReceived.value = finalTotal;
            }
        }
        const received = parseFloat(amountReceived.value || 0);
        const change = Math.max(0, received - finalTotal);
        document.getElementById('changeDisplay').textContent = fmtVnd(change);
    } else {
        receivedGroup.style.display = 'none';
        changeRow.style.display = 'none';
    }
}

barcodeInput.addEventListener('input', renderProducts);
categoryFilter.addEventListener('change', renderProducts);
discountInput.addEventListener('input', recalcTotals);
amountReceived.addEventListener('input', recalcTotals);
paymentMethod.addEventListener('change', recalcTotals);

// Hỗ trợ máy quét mã vạch: nhấn Enter sẽ tìm chính xác barcode/SKU và thêm vào giỏ
barcodeInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const code = barcodeInput.value.trim().toLowerCase();
        if (!code) return;
        const exact = ALL_PRODUCTS.find(p => p.barcode.toLowerCase() === code || p.sku.toLowerCase() === code);
        if (exact) {
            addToCart(exact.id);
            barcodeInput.value = '';
            renderProducts();
        }
    }
});

document.getElementById('clearCartBtn').addEventListener('click', function() {
    if (cart.length > 0 && confirm('Xóa toàn bộ giỏ hàng?')) {
        cart = [];
        amountReceived.value = 0;
        discountInput.value = 0;
        renderCart();
    }
});

renderProducts();
renderCart();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
