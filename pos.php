<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 
?>

<!-- Font Awesome for Professional Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Include the local Camera Library -->
<script src="assets/js/html5-qrcode.min.js"></script>

<div class="pos-shell flex flex-col lg:flex-row gap-4 lg:gap-6 min-w-0">

     <!-- LEFT SIDE: Scanning & Item List -->
    <div class="pos-main lg:w-2/3 flex flex-col gap-4 lg:gap-5 min-w-0 min-h-0">

        <!-- Search & Camera Bar -->
        <div class="relative group shrink-0">
            <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none z-10">
                <i class="fa-solid fa-magnifying-glass text-kwikBlue text-xl"></i>
            </div>
            <input type="text" id="barcode-input" autofocus autocomplete="off"
                placeholder="Scan Barcode or Type Name..." 
                class="block w-full pl-10 md:pl-14 pr-16 md:pr-20 py-4 md:py-6 bg-white border border-gray-100 rounded-3xl text-lg md:text-xl shadow-[0_10px_30px_-15px_rgba(0,0,0,0.1)] focus:outline-none focus:ring-4 focus:ring-blue-50 transition-all placeholder-gray-400">
            
            <button onclick="startCamera()" class="absolute right-3 top-3 bottom-3 w-14 bg-kwikBlue text-white rounded-2xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-200 z-10">
                <i class="fa-solid fa-camera text-xl"></i>
            </button>

            <!-- Live search suggestions -->
            <div id="search-suggestions" class="hidden absolute left-0 right-0 top-full mt-2 bg-white border border-gray-100 rounded-2xl shadow-[0_20px_50px_-15px_rgba(0,0,0,0.15)] z-50 overflow-hidden max-h-80 overflow-y-auto"></div>
        </div>

        <!-- Keyboard shortcut hints (desktop only) -->
        <div class="hidden md:flex flex-wrap gap-2 px-1 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-100 rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-black">F1</kbd> Search
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-100 rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-black">F2</kbd> Cash
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-100 rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-black">F3</kbd> Momo
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-100 rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                <kbd class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-black">Enter</kbd> Complete Sale <span class="normal-case font-medium">(Cash)</span>
            </span>
        </div>

        <!-- Quick Select Grid -->
         <div class="flex gap-4 overflow-x-auto pb-2 no-scrollbar shrink-0">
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
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-gray-800 leading-tight line-clamp-2" title="<?php echo htmlspecialchars($item['product_name']); ?>"><?php echo $item['product_name']; ?></p>
                    <p class="text-xs font-black text-kwikBlue">GH₵ <?php echo number_format($item['selling_price'], 2); ?></p>
                </div>
            </button>
            <?php endwhile; ?>
        </div>

        <!-- Cart Table (scrolls internally; does not push sidebar away) -->
        <div class="pos-cart bg-white flex-1 min-h-[200px] lg:min-h-0 rounded-[2rem] shadow-[0_15px_40px_-20px_rgba(0,0,0,0.1)] border border-gray-50 overflow-hidden flex flex-col">
            <div class="overflow-y-auto overflow-x-auto flex-1 min-h-0 p-4 sm:p-6">
                <table class="w-full min-w-[480px]">
                    <thead>
                        <tr class="text-[11px] font-black text-gray-300 uppercase tracking-[0.2em] border-b border-gray-50">
                            <th class="pb-4 text-left pl-2 sm:pl-4">Product</th>
                            <th class="pb-4 text-center">Qty</th>
                            <th class="pb-4 text-center hidden sm:table-cell">Price</th>
                            <th class="pb-4 text-right pr-2 sm:pr-4">Total</th>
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
    
    <!-- RIGHT SIDE: Totals & Checkout — stays visible while cart scrolls -->
    <div class="pos-sidebar lg:w-1/3 lg:min-w-[300px] w-full shrink-0 bg-kwikDark text-white rounded-3xl shadow-2xl flex flex-col overflow-hidden">
        <div class="p-6 sm:p-8 flex-1 overflow-y-auto min-h-0">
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
                        <span class="text-[10px]">CASH <span class="opacity-60 font-normal">(F2)</span></span>
                    </button>
                    <button onclick="setPayment('MOMO')" id="btn-momo" class="pay-btn bg-gray-900 border-2 border-gray-800 py-4 rounded-2xl font-black text-gray-500 hover:text-white transition-all flex flex-col items-center gap-1">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <span class="text-[10px]">MOMO <span class="opacity-60 font-normal">(F3)</span></span>
                    </button>
                </div>
            </div>

            <!-- Cash: Amount Tendered & Change -->
            <div id="cash-payment-section" class="mt-8 space-y-4">
                <div>
                    <label class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Amount Tendered</label>
                    <div class="relative mt-2">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-bold text-sm">GH₵</span>
                        <input type="number" id="amount-tendered" min="0" step="0.01" placeholder="0.00"
                            class="w-full pl-14 pr-4 py-4 bg-gray-900 border border-gray-700 rounded-2xl text-white text-xl font-bold outline-none focus:ring-4 focus:ring-blue-900 focus:border-kwikBlue transition-all">
                    </div>
                </div>
                <div id="change-due-box" class="hidden bg-emerald-900/40 border border-emerald-700/50 rounded-2xl p-5">
                    <p class="text-[10px] font-bold text-emerald-400 uppercase tracking-widest mb-1">Change Due</p>
                    <p id="change-due" class="text-4xl font-black text-emerald-300 tracking-tighter">GH₵ 0.00</p>
                </div>
                <p id="insufficient-cash-msg" class="hidden text-xs font-bold text-red-400">Amount tendered is less than total.</p>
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
let searchDebounce = null;
let suggestionIndex = -1;
let currentSuggestions = [];

const barcodeInput = document.getElementById('barcode-input');
const suggestionsBox = document.getElementById('search-suggestions');
const amountTenderedInput = document.getElementById('amount-tendered');

// --- 1. THE IMPROVED PROCEDURAL BEEP ---
function playScannerBeep() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();

        oscillator.type = "sine"; 
        oscillator.frequency.setValueAtTime(1200, audioCtx.currentTime);
        gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.1);

        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);

        oscillator.start();
        oscillator.stop(audioCtx.currentTime + 0.1);
    } catch (e) { console.log("Audio feedback error:", e); }
}

function getCartTotal() {
    return cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// --- 2. LIVE SEARCH SUGGESTIONS ---
function hideSuggestions() {
    suggestionsBox.classList.add('hidden');
    suggestionsBox.innerHTML = '';
    suggestionIndex = -1;
    currentSuggestions = [];
}

function selectSuggestion(product) {
    hideSuggestions();
    barcodeInput.value = '';
    addToCart(product);
    playScannerBeep();
    barcodeInput.focus();
}

function renderSuggestions(products) {
    currentSuggestions = products;
    suggestionIndex = -1;

    if (!products.length) {
        hideSuggestions();
        return;
    }

    suggestionsBox.innerHTML = products.map((p, i) => `
        <button type="button" data-suggestion-index="${i}"
            class="suggestion-item w-full flex items-center gap-4 px-5 py-4 hover:bg-blue-50 transition-colors text-left border-b border-gray-50 last:border-0">
            <div class="w-10 h-10 rounded-xl bg-gray-50 overflow-hidden flex-none">
                <img src="uploads/products/${p.product_image}" class="w-full h-full object-cover" onerror="this.src='assets/images/default.png'">
            </div>
            <div class="min-w-0 flex-1">
                <p class="font-bold text-gray-800 text-sm leading-tight" title="${escapeHtml(p.product_name)}">${escapeHtml(p.product_name)}</p>
                <p class="text-[10px] text-gray-400 font-medium">${escapeHtml(p.barcode)} · Stock: ${p.stock_quantity}</p>
            </div>
            <span class="font-black text-kwikBlue text-sm flex-none">GH₵ ${parseFloat(p.selling_price).toFixed(2)}</span>
        </button>
    `).join('');

    suggestionsBox.querySelectorAll('.suggestion-item').forEach(btn => {
        btn.addEventListener('click', () => {
            const idx = parseInt(btn.dataset.suggestionIndex, 10);
            selectSuggestion(currentSuggestions[idx]);
        });
    });

    suggestionsBox.classList.remove('hidden');
}

function highlightSuggestion(index) {
    const items = suggestionsBox.querySelectorAll('.suggestion-item');
    items.forEach((el, i) => {
        el.classList.toggle('bg-blue-50', i === index);
        el.classList.toggle('ring-2', i === index);
        el.classList.toggle('ring-kwikBlue', i === index);
    });
}

async function fetchSuggestions(query) {
    if (!navigator.onLine && window.KwikOffline) {
        const data = await KwikOffline.searchProducts(query);
        renderSuggestions(data);
        return;
    }
    fetch(`actions/search_products.php?q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(data => renderSuggestions(data))
        .catch(async () => {
            if (window.KwikOffline) {
                const data = await KwikOffline.searchProducts(query);
                renderSuggestions(data);
            } else {
                hideSuggestions();
            }
        });
}

barcodeInput.addEventListener('input', (e) => {
    const query = e.target.value.trim();
    clearTimeout(searchDebounce);

    if (query.length < 1) {
        hideSuggestions();
        return;
    }

    searchDebounce = setTimeout(() => fetchSuggestions(query), 150);
});

barcodeInput.addEventListener('keydown', (e) => {
    const items = suggestionsBox.querySelectorAll('.suggestion-item');

    if (e.key === 'ArrowDown' && items.length) {
        e.preventDefault();
        suggestionIndex = Math.min(suggestionIndex + 1, items.length - 1);
        highlightSuggestion(suggestionIndex);
        return;
    }
    if (e.key === 'ArrowUp' && items.length) {
        e.preventDefault();
        suggestionIndex = Math.max(suggestionIndex - 1, 0);
        highlightSuggestion(suggestionIndex);
        return;
    }
    if (e.key === 'Escape') {
        hideSuggestions();
        return;
    }
    if (e.key === 'Enter') {
        e.preventDefault();
        if (suggestionIndex >= 0 && currentSuggestions[suggestionIndex]) {
            selectSuggestion(currentSuggestions[suggestionIndex]);
        } else {
            const query = e.target.value.trim();
            if (query) {
                fetchProduct(query);
                e.target.value = '';
                hideSuggestions();
            }
        }
    }
});

document.addEventListener('click', (e) => {
    if (!e.target.closest('#barcode-input') && !e.target.closest('#search-suggestions')) {
        hideSuggestions();
    }
});

// --- 3. KEYBOARD SHORTCUTS ---
document.addEventListener('keydown', (e) => {
    const tag = document.activeElement.tagName;
    const isQtyInput = document.activeElement.classList.contains('qty-input');

    if (e.key === 'F1') {
        e.preventDefault();
        barcodeInput.focus();
        barcodeInput.select();
        return;
    }
    if (e.key === 'F2') {
        e.preventDefault();
        setPayment('CASH');
        return;
    }
    if (e.key === 'F3') {
        e.preventDefault();
        setPayment('MOMO');
        return;
    }

    if (e.key === 'Enter' && !isQtyInput) {
        const activeId = document.activeElement.id;

        if (activeId === 'barcode-input') return;

        if (paymentMethod === 'CASH' && cart.length > 0 && (activeId === 'amount-tendered' || (tag !== 'INPUT' && tag !== 'TEXTAREA'))) {
            e.preventDefault();
            processCheckout();
        }
    }
});

// --- 4. FETCH PRODUCT LOGIC ---
async function fetchProduct(barcode) {
    if (isProcessing) return;
    isProcessing = true;

    const finish = () => setTimeout(() => { isProcessing = false; }, 500);

    if (!navigator.onLine && window.KwikOffline) {
        const data = await KwikOffline.getProductByBarcode(barcode);
        if (!data) alert('Item not found in offline cache. Connect to refresh catalog.');
        else { addToCart(data); playScannerBeep(); }
        finish();
        return;
    }

    fetch(`actions/fetch_product.php?barcode=${encodeURIComponent(barcode)}`)
        .then(res => res.json())
        .then(data => {
            if (data.error) alert(data.error);
            else { addToCart(data); playScannerBeep(); }
            finish();
        })
        .catch(async () => {
            if (window.KwikOffline) {
                const data = await KwikOffline.getProductByBarcode(barcode);
                if (!data) alert('Item not found. Check connection or refresh catalog.');
                else { addToCart(data); playScannerBeep(); }
            }
            finish();
        });
}

// --- 5. SMART CART LOGIC (With Stock Limits) ---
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

// --- 6. CAMERA SCANNER (With Cooldown Guard) ---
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

// --- 7. UI RENDERER ---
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
                <td class="py-4 sm:py-6 pl-2 sm:pl-4">
                    <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                        <div class="w-8 h-8 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-gray-50 flex-none overflow-hidden border shadow-sm">
                            <img src="uploads/products/${item.image}" 
                                 class="w-full h-full object-cover"
                                 onerror="this.src='assets/images/default.png'">
                        </div>
                        <div class="font-bold text-gray-800 text-xs sm:text-sm leading-snug min-w-0 break-words" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>
                    </div>
                </td>
                <td class="py-4 sm:py-6">
                    <div class="flex items-center justify-center gap-1 border border-gray-100 rounded-2xl p-1 w-36 sm:w-44 mx-auto shadow-sm bg-gray-50/50">
                        <button onclick="updateQty(${index}, -1)" class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl text-gray-500 hover:bg-red-50 hover:text-red-500 font-black text-xl transition-colors flex items-center justify-center">−</button>
                        <input type="number" min="1" max="${item.stock_limit}" value="${item.qty}"
                            class="qty-input w-12 sm:w-14 text-center font-black text-kwikBlue text-lg sm:text-xl bg-white border border-gray-200 rounded-xl py-2 outline-none focus:ring-2 focus:ring-kwikBlue"
                            onchange="setQtyDirect(${index}, this.value)"
                            onkeydown="if(event.key==='Enter'){event.preventDefault();this.blur();}">
                        <button onclick="updateQty(${index}, 1)" class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl text-gray-500 hover:bg-emerald-50 hover:text-emerald-600 font-black text-xl transition-colors flex items-center justify-center">+</button>
                    </div>
                </td>
                <td class="py-4 sm:py-6 text-center text-gray-500 font-medium text-xs sm:text-sm hidden sm:table-cell">${item.price.toFixed(2)}</td>
                <td class="py-4 sm:py-6 text-right font-black text-gray-800 pr-2 sm:pr-4 text-xs sm:text-sm">
                    <span class="text-[10px] text-gray-400 font-normal tracking-tighter">GH₵</span> ${itemTotal.toFixed(2)}
                </td>
                <td class="py-4 sm:py-6 text-right pr-2 sm:pr-4">
                    <button onclick="removeItem(${index})" title="Remove item" class="w-10 h-10 rounded-xl text-gray-300 hover:bg-red-50 hover:text-kwikRed transition-all inline-flex items-center justify-center">
                        <i class="fa-solid fa-trash-can text-base"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    document.getElementById('grand-total').innerHTML = `<span class="text-2xl text-gray-400 font-normal tracking-tighter">GH₵</span> ${total.toFixed(2)}`;
    document.getElementById('subtotal').innerText = `GH₵ ${total.toFixed(2)}`;
    document.getElementById('item-count').innerText = cart.length;
    updateChangeDue();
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

function setQtyDirect(index, value) {
    const item = cart[index];
    const qty = parseInt(value, 10);

    if (isNaN(qty) || qty < 1) {
        renderCart();
        return;
    }
    if (qty > item.stock_limit) {
        alert(`❌ Max stock reached (${item.stock_limit}).`);
        renderCart();
        return;
    }
    item.qty = qty;
    renderCart();
}

function removeItem(index) {
    const item = cart[index];
    if (!item) return;
    if (!confirm(`Remove "${item.name}" from the cart?`)) return;
    cart.splice(index, 1);
    renderCart();
}

function setPayment(method) {
    paymentMethod = method;
    const btnCash = document.getElementById('btn-cash');
    const btnMomo = document.getElementById('btn-momo');
    const cashSection = document.getElementById('cash-payment-section');
    
    if (method === 'CASH') {
        btnCash.className = 'pay-btn bg-kwikBlue border-2 border-kwikBlue py-4 rounded-2xl font-black text-white transition-all flex flex-col items-center gap-1 shadow-lg';
        btnMomo.className = 'pay-btn bg-gray-50 border border-gray-100 py-4 rounded-2xl font-black text-gray-400 flex flex-col items-center gap-1';
        cashSection.classList.remove('hidden');
        if (document.activeElement !== barcodeInput) amountTenderedInput.focus();
    } else {
        btnMomo.className = 'pay-btn bg-[#0056D2] border-2 border-kwikBlue py-4 rounded-2xl font-black text-white transition-all flex flex-col items-center gap-1 shadow-lg';
        btnCash.className = 'pay-btn bg-gray-50 border border-gray-100 py-4 rounded-2xl font-black text-gray-400 flex flex-col items-center gap-1';
        cashSection.classList.add('hidden');
        amountTenderedInput.value = '';
        updateChangeDue();
    }
}

function updateChangeDue() {
    const changeBox = document.getElementById('change-due-box');
    const changeEl = document.getElementById('change-due');
    const insufficientMsg = document.getElementById('insufficient-cash-msg');
    const total = getCartTotal();
    const tendered = parseFloat(amountTenderedInput.value) || 0;

    if (paymentMethod !== 'CASH' || tendered <= 0) {
        changeBox.classList.add('hidden');
        insufficientMsg.classList.add('hidden');
        return;
    }

    const change = tendered - total;

    if (change >= 0) {
        changeBox.classList.remove('hidden');
        insufficientMsg.classList.add('hidden');
        changeEl.textContent = `GH₵ ${change.toFixed(2)}`;
    } else {
        changeBox.classList.add('hidden');
        insufficientMsg.classList.remove('hidden');
    }
}

amountTenderedInput.addEventListener('input', updateChangeDue);

async function processCheckout() {
    if (cart.length === 0) return alert("Select at least one product first.");
    const total = getCartTotal();

    if (paymentMethod === 'CASH') {
        const tendered = parseFloat(amountTenderedInput.value) || 0;
        if (tendered < total) {
            alert("Amount tendered is less than the total. Please enter sufficient cash.");
            amountTenderedInput.focus();
            return;
        }
    }

    const payload = { cart: cart, total: total, payment_method: paymentMethod };

    if (!navigator.onLine && window.KwikOffline) {
        await KwikOffline.queueSale(payload);
        const changeMsg = (paymentMethod === 'CASH' && parseFloat(amountTenderedInput.value) > total)
            ? `\nChange: GH₵ ${(parseFloat(amountTenderedInput.value) - total).toFixed(2)}`
            : '';
        alert("📴 Sale saved offline. It will sync automatically when you're back online." + changeMsg);
        cart = [];
        amountTenderedInput.value = '';
        renderCart();
        KwikOffline.updateStatusBar();
        barcodeInput.focus();
        return;
    }

    try {
        const response = await fetch('actions/process_checkout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await response.json();
        if (result.success) {
            const changeMsg = (paymentMethod === 'CASH' && parseFloat(amountTenderedInput.value) > total)
                ? `\nChange: GH₵ ${(parseFloat(amountTenderedInput.value) - total).toFixed(2)}`
                : '';
            alert("✅ Transaction Saved. Stock Deducted." + changeMsg);
            cart = [];
            amountTenderedInput.value = '';
            renderCart();
            if (window.KwikOffline) KwikOffline.refreshProductCache();
            barcodeInput.focus();
        } else {
            alert("❌ Sale Error: " + result.message);
        }
    } catch (e) {
        if (window.KwikOffline) {
            await KwikOffline.queueSale(payload);
            alert("📴 Connection lost. Sale queued for sync when online.");
            cart = [];
            amountTenderedInput.value = '';
            renderCart();
            KwikOffline.updateStatusBar();
        } else {
            alert("❌ Network error. Please try again.");
        }
    }
}

</script>

<?php include 'includes/footer.php'; ?>