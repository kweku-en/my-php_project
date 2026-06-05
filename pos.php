<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 
?>

<!-- Font Awesome for Professional Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Include the local Camera Library -->
<script src="assets/js/html5-qrcode.min.js"></script>

<div class="flex flex-col lg:flex-row gap-6 h-[calc(100vh-120px)]">
    
     <!-- LEFT SIDE: Scanning & Item List (Matching the Image) -->
    <div class="lg:w-2/3 flex flex-col gap-8">
        
        <!-- Search & Camera Bar -->
        <div class="relative group">
            <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-kwikBlue text-xl"></i>
            </div>
            <input type="text" id="barcode-input" autofocus
                placeholder="Scan Barcode or Type Name..." 
                class="block w-full pl-14 pr-20 py-6 bg-white border border-gray-100 rounded-3xl text-xl shadow-[0_10px_30px_-15px_rgba(0,0,0,0.1)] focus:outline-none focus:ring-4 focus:ring-blue-50 transition-all placeholder-gray-400">
            
            <button onclick="startCamera()" class="absolute right-3 top-3 bottom-3 w-14 bg-kwikBlue text-white rounded-2xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-200">
                <i class="fa-solid fa-camera text-xl"></i>
            </button>
        </div>

        <!-- Quick Select Grid -->
         <div class="flex gap-4 overflow-x-auto pb-4 no-scrollbar">
            <?php
            $quickItems = $conn->query("SELECT * FROM products WHERE is_active = 1 LIMIT 6");
            while($item = $quickItems->fetch_assoc()):
            ?>
            <button onclick="fetchProduct('<?php echo $item['barcode']; ?>')"
                class="flex-none w-48 bg-white p-4 rounded-3xl border border-gray-50 shadow-[0_8px_20px_-10px_rgba(0,0,0,0.08)] hover:shadow-xl hover:-translate-y-1 transition-all flex items-center gap-4 text-left group">
                <div class="w-12 h-12 rounded-xl bg-gray-50 overflow-hidden flex-none">
                    <img src="uploads/products/<?php echo $item['product_image']; ?>" 
                         class="w-full h-full object-cover" 
                         onerror="this.src='assets/images/default.png'">
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-bold text-gray-800 truncate"><?php echo $item['product_name']; ?></p>
                    <p class="text-xs font-black text-kwikBlue">GH₵ <?php echo number_format($item['selling_price'], 2); ?></p>
                </div>
            </button>
            <?php endwhile; ?>
        </div>

        <!-- Cart Table -->
        <div class="bg-white flex-1 rounded-[2rem] shadow-[0_15px_40px_-20px_rgba(0,0,0,0.1)] border border-gray-50 overflow-hidden flex flex-col">
            <div class="overflow-y-auto flex-1 p-6">
                <table class="w-full">
                    <thead>
                        <tr class="text-[11px] font-black text-gray-300 uppercase tracking-[0.2em] border-b border-gray-50">
                            <th class="pb-4 text-left pl-4">Product</th>
                            <th class="pb-4 text-center">Qty</th>
                            <th class="pb-4 text-center">Price</th>
                            <th class="pb-4 text-right pr-4">Total</th>
                            <th class="pb-4 w-10"></th>
                        </tr>
                    </thead>
                    <tbody id="cart-table-body" class="divide-y divide-gray-50">
                        <!-- Items appear here via JS -->
                    </tbody>
                </table>
                
                <div id="empty-cart-msg" class="h-full flex flex-col items-center justify-center text-gray-200 py-20">
                    <i class="fa-solid fa-cart-shopping text-6xl mb-4 opacity-10"></i>
                    <p class="font-bold uppercase tracking-widest text-xs opacity-30">Cart is Empty</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- RIGHT SIDE: Totals & Checkout (30%) -->
    <div class="lg:w-1/3 bg-kwikDark text-white rounded-3xl shadow-2xl flex flex-col overflow-hidden">
        <div class="p-8 flex-1">
            <h3 class="text-xl font-bold mb-8 border-b border-gray-800 pb-4 text-blue-400 flex items-center gap-2">
                <i class="fa-solid fa-receipt opacity-50 text-sm"></i> Order Summary
            </h3>
            
            <div class="space-y-4 text-sm">
                <div class="flex justify-between text-gray-400 font-medium">
                    <span>Items Count</span>
                    <span id="item-count" class="text-white">0</span>
                </div>
                <div class="flex justify-between text-gray-400 font-medium">
                    <span>Subtotal</span>
                    <span id="subtotal" class="text-white">GH₵ 0.00</span>
                </div>
            </div>

            <div class="mt-12">
                <p class="text-[10px] text-kwikTeal font-bold uppercase tracking-[0.2em] mb-2">Grand Total</p>
                <h2 id="grand-total" class="text-6xl font-black text-white tracking-tighter">
                    <span class="text-2xl text-gray-500 font-normal">GH₵</span> 0.00
                </h2>
            </div>

            <!-- Payment Selection -->
            <div class="mt-12 space-y-4">
                <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Payment Method</label>
                <div class="grid grid-cols-2 gap-4">
                    <button onclick="setPayment('CASH')" id="btn-cash" class="pay-btn bg-kwikBlue border-2 border-kwikBlue py-4 rounded-2xl font-black text-white transition-all flex flex-col items-center gap-1">
                        <i class="fa-solid fa-money-bill-1-wave"></i>
                        <span class="text-[10px]">CASH</span>
                    </button>
                    <button onclick="setPayment('MOMO')" id="btn-momo" class="pay-btn bg-gray-900 border-2 border-gray-800 py-4 rounded-2xl font-black text-gray-500 hover:text-white transition-all flex flex-col items-center gap-1">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <span class="text-[10px]">MOMO</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Checkout Action -->
        <button onclick="processCheckout()" class="bg-kwikTeal hover:bg-emerald-500 text-white py-10 transition-all flex items-center justify-center gap-4 group shadow-[0_-10px_40px_rgba(16,185,129,0.2)]">
            <span class="text-3xl font-black italic">COMPLETE SALE</span>
            <i class="fa-solid fa-circle-check text-3xl group-hover:scale-125 transition-transform"></i>
        </button>
    </div>
</div>

<!-- Camera Modal -->
<div id="camera-modal" class="fixed inset-0 z-[60] hidden bg-kwikDark/90 backdrop-blur-md flex items-center justify-center p-6">
    <div class="w-full max-w-lg bg-white rounded-[2.5rem] overflow-hidden shadow-2xl">
        <div class="p-6 border-b flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-800">Scan Item</h3>
            <button onclick="stopCamera()" class="w-12 h-12 rounded-full bg-red-50 text-kwikRed flex items-center justify-center">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <!-- <div id="reader" class="w-full"></div> -->
        <div id="reader" style="width: 100%; min-height: 250px; background: #000;"></div>
    </div>
</div>

<script>
// --- GLOBAL STATE ---
let lastResult = "";
let lastTime = 0;
let cart = [];
let isProcessing = false;
let paymentMethod = 'CASH';
let html5QrCode = null;

// --- 1. THE IMPROVED PROCEDURAL BEEP ---
function playScannerBeep() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();

        oscillator.type = "sine"; 
        oscillator.frequency.setValueAtTime(1200, audioCtx.currentTime); // Professional pitch
        gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.1);

        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);

        oscillator.start();
        oscillator.stop(audioCtx.currentTime + 0.1);
    } catch (e) { console.log("Audio feedback error:", e); }
}

// --- 2. KEYBOARD / LASER SCANNER LISTENER ---
document.getElementById('barcode-input').addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        const query = e.target.value.trim();
        if (query) fetchProduct(query);
        e.target.value = '';
    }
});

// --- 3. FETCH PRODUCT LOGIC ---
function fetchProduct(barcode) {
    if (isProcessing) return;
    isProcessing = true;

    fetch(`actions/fetch_product.php?barcode=${encodeURIComponent(barcode)}`)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
            } else {
                addToCart(data);
                playScannerBeep();
            }
            // 0.5s pause to prevent rapid server calls
            setTimeout(() => { isProcessing = false; }, 500); 
        })
        .catch(err => {
            console.error(err);
            isProcessing = false;
        });
}

// --- 4. SMART CART LOGIC (With Stock Limits) ---
function addToCart(product) {
    const existing = cart.find(item => item.id === product.id);
    let stockAvailable = parseInt(product.stock_quantity);

    if (existing) {
        if (existing.qty >= stockAvailable) {
            alert(`⚠️ Only ${stockAvailable} in stock. Cannot add more.`);
            return;
        }
        existing.qty++;
    } else {
        if (stockAvailable <= 0) {
            alert("🚫 This product is currently Out of Stock!");
            return;
        }
        cart.push({
            id: product.id,
            name: product.product_name,
            price: parseFloat(product.selling_price),
            qty: 1,
            stock_limit: stockAvailable,
            image: product.product_image
        });
    }
    renderCart();
}

// --- 5. CAMERA SCANNER (With Cooldown Guard) ---
function startCamera() {
    document.getElementById('camera-modal').classList.remove('hidden');
    
    // Clear instance to prevent memory leaks
    if(html5QrCode) html5QrCode.clear();

    html5QrCode = new Html5Qrcode("reader", { 
        formatsToSupport: [
            Html5QrcodeSupportedFormats.EAN_13, 
            Html5QrcodeSupportedFormats.UPC_A,
            Html5QrcodeSupportedFormats.EAN_8
        ] 
    });

    html5QrCode.start(
        { facingMode: "environment" }, 
        { fps: 25, qrbox: { width: 250, height: 180 } }, 
        (decodedText) => {
            const now = Date.now();
            
            // FIX: If same barcode scanned within 2.5 seconds, ignore it.
            if (decodedText === lastResult && (now - lastTime) < 2500) {
                console.log("Duplicate scan ignored.");
                return; 
            }

            // Record this scan
            lastResult = decodedText;
            lastTime = now;

            fetchProduct(decodedText);
            
            if (navigator.vibrate) navigator.vibrate(80);
        }
    ).catch(err => alert("Camera start failed: Check HTTPS."));
}

function stopCamera() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('camera-modal').classList.add('hidden');
            lastResult = ""; // Reset scan history when closing
        });
    }
}

// --- 6. UI RENDERER ---
function renderCart() {
    const tbody = document.getElementById('cart-table-body');
    const emptyMsg = document.getElementById('empty-cart-msg');
    tbody.innerHTML = '';
    let total = 0;

    if (cart.length > 0) {
        emptyMsg.classList.add('hidden');
    } else {
        emptyMsg.classList.remove('hidden');
    }

    cart.forEach((item, index) => {
        let itemTotal = item.price * item.qty;
        total += itemTotal;

        tbody.innerHTML += `
            <tr class="group border-b border-gray-50">
                <td class="py-6 flex items-center gap-4 pl-4">
                    <div class="w-12 h-12 rounded-xl bg-gray-50 flex-none overflow-hidden border shadow-sm">
                        <img src="uploads/products/${item.image}" 
                             class="w-full h-full object-cover"
                             onerror="this.src='assets/images/default.png'">
                    </div>
                    <div class="font-bold text-gray-800">${item.name}</div>
                </td>
                <td class="py-6">
                    <div class="flex items-center justify-center border border-gray-100 rounded-xl p-1 w-28 mx-auto shadow-sm">
                        <button onclick="updateQty(${index}, -1)" class="w-8 h-8 rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-500 font-bold">-</button>
                        <span class="flex-1 text-center font-bold text-kwikBlue">${item.qty}</span>
                        <button onclick="updateQty(${index}, 1)" class="w-8 h-8 rounded-lg text-gray-400 hover:bg-emerald-50 hover:text-emerald-500 font-bold">+</button>
                    </div>
                </td>
                <td class="py-6 text-center text-gray-500 font-medium">${item.price.toFixed(2)}</td>
                <td class="py-6 text-right font-black text-gray-800 pr-4">
                    <span class="text-[10px] text-gray-400 font-normal tracking-tighter">GH₵</span> ${itemTotal.toFixed(2)}
                </td>
                <td class="py-6 text-right pr-4">
                    <button onclick="removeItem(${index})" class="text-gray-300 hover:text-kwikRed transition-all">
                        <i class="fa-solid fa-circle-xmark text-lg"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    document.getElementById('grand-total').innerHTML = `<span class="text-2xl text-gray-400 font-normal tracking-tighter">GH₵</span> ${total.toFixed(2)}`;
    document.getElementById('subtotal').innerText = `GH₵ ${total.toFixed(2)}`;
    document.getElementById('item-count').innerText = cart.length;  
}

function updateQty(index, change) {
    let item = cart[index];
    if (change > 0 && (item.qty + change) > item.stock_limit) {
        alert(`❌ Max stock reached (${item.stock_limit}).`);
        return;
    }
    item.qty += change;
    if (item.qty <= 0) cart.splice(index, 1);
    renderCart();
}

function removeItem(index) {
    cart.splice(index, 1);
    renderCart();
}

function setPayment(method) {
    paymentMethod = method;
    const btnCash = document.getElementById('btn-cash');
    const btnMomo = document.getElementById('btn-momo');
    
    if (method === 'CASH') {
        btnCash.className = 'pay-btn bg-kwikBlue border-2 border-kwikBlue py-4 rounded-2xl font-black text-white transition-all flex flex-col items-center gap-1 shadow-lg';
        btnMomo.className = 'pay-btn bg-gray-50 border border-gray-100 py-4 rounded-2xl font-black text-gray-400 flex flex-col items-center gap-1';
    } else {
        btnMomo.className = 'pay-btn bg-[#0056D2] border-2 border-kwikBlue py-4 rounded-2xl font-black text-white transition-all flex flex-col items-center gap-1 shadow-lg';
        btnCash.className = 'pay-btn bg-gray-50 border border-gray-100 py-4 rounded-2xl font-black text-gray-400 flex flex-col items-center gap-1';
    }
}

async function processCheckout() {
    if (cart.length === 0) return alert("Select at least one product first.");
    const total = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    
    const response = await fetch('actions/process_checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cart: cart, total: total, payment_method: paymentMethod })
    });

    const result = await response.json();
    if (result.success) {
        alert("✅ Transaction Saved. Stock Deducted.");
        cart = []; renderCart();
        document.getElementById('barcode-input').focus();
    } else {
        alert("❌ Sale Error: " + result.message);
    }
}
</script>

<?php include 'includes/footer.php'; ?>