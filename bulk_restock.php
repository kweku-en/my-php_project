<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 
?>

<!-- Include the Camera Library -->
<script src="https://unpkg.com/html5-qrcode"></script>

<div class="max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-6 px-4 md:px-0">
        <div>
            <h2 class="text-3xl font-black text-kwikDark">Bulk Restock</h2>
            <p class="text-gray-500 text-sm">Use your camera or scanner to update stock.</p>
        </div>
        <a href="inventory.php" class="bg-gray-100 px-4 py-2 rounded-lg font-bold text-gray-600">Back</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- SCANNING SECTION -->
        <div class="lg:col-span-1 space-y-4 px-4 md:px-0">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <label class="block text-xs font-bold text-kwikBlue uppercase mb-4 tracking-widest">Input Method</label>
                
                <!-- Manual Scanner Input -->
                <input type="text" id="restock_scan" autofocus placeholder="Scan with Laser..." 
                    class="w-full p-4 border-2 border-kwikBlue rounded-xl text-xl outline-none mb-4 focus:ring-4 focus:ring-blue-50">
                
                <div class="flex items-center gap-4 mb-6">
                    <hr class="flex-1"> <span class="text-xs text-gray-400 font-bold">OR</span> <hr class="flex-1">
                </div>

                <!-- Camera Trigger Button -->
                <button type="button" onclick="startCamera()" class="w-full bg-kwikBlue text-white p-4 rounded-xl font-bold flex items-center justify-center gap-3 hover:bg-blue-700 transition shadow-lg shadow-blue-100">
                    <i class="fa-solid fa-camera text-5xl"></i>
                    <span>USE CAMERA SCANNER</span>
                </button>
            </div>

            <!-- Manual Selection as a fallback -->
            <div class="bg-white p-4 rounded-2xl border border-gray-200">
                 <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Manual Select</label>
                 <select id="manual_select" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50 outline-none">
                    <option value="">Search items...</option>
                    <?php 
                    $prods = $conn->query("SELECT id, product_name, barcode FROM products ORDER BY product_name ASC");
                    while($p = $prods->fetch_assoc()) {
                        echo "<option value='".$p['barcode']."'>".$p['product_name']."</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <!-- LIST SECTION -->
        <div class="lg:col-span-2 px-4 md:px-0">
            <form action="actions/process_bulk_restock.php" method="POST">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden min-h-[400px] flex flex-col">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 border-b text-xs font-bold text-gray-400 uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Product Details</th>
                                <th class="px-6 py-4">Stock</th>
                                <th class="px-6 py-4 w-32">Adding</th>
                                <th class="px-6 py-4 text-right"></th>
                            </tr>
                        </thead>
                        <tbody id="restock-list" class="divide-y divide-gray-100">
                            <!-- Scanned items appear here -->
                        </tbody>
                    </table>

                    <div id="empty-state" class="flex-1 flex flex-col items-center justify-center p-20 text-gray-400 italic">
                        <span class="text-4xl mb-4">📦</span>
                        <p>No items added yet. Start scanning!</p>
                    </div>

                    <div class="p-6 bg-gray-50 border-t flex justify-between items-center">
                        <p class="text-xs text-gray-500 font-medium">Items in list: <span id="item-count" class="font-bold">0</span></p>
                        <button type="submit" id="submit-btn" disabled 
                            class="bg-kwikTeal text-white px-10 py-4 rounded-xl font-black text-lg opacity-50 cursor-not-allowed shadow-xl shadow-emerald-100 transition-all">
                            CONFIRM RESTOCK
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- CAMERA MODAL -->
<!-- CAMERA MODAL -->
<div id="camera-modal" class="fixed inset-0 z-[100] hidden bg-black bg-opacity-90 flex flex-col items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl overflow-hidden shadow-2xl">
        <div class="p-4 border-b flex justify-between items-center">
            <h3 class="font-bold text-gray-800">Scan Product Barcode</h3>
            <button type="button" onclick="stopCamera()" class="text-kwikRed font-black text-2xl p-2">✕</button>
        </div>
        
        <!-- FORCE MIN-HEIGHT TO PREVENT BLACK BOX COLLAPSE -->
        <div id="reader" style="width: 100%; min-height: 300px; background: #000;"></div>
        
        <div class="p-6 bg-gray-50 text-center">
            <p class="text-xs text-gray-400">Keep scanning items one by one...</p>
        </div>
    </div>
</div>

<script>

let lastResult = "";
let lastTime = 0;

// Professional procedural scanner beep
function playScannerBeep() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();

        oscillator.type = "sine"; 
        oscillator.frequency.setValueAtTime(1400, audioCtx.currentTime); // Sharp clear tone
        
        gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime); // Low volume so it's not annoying
        gainNode.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.1); // Quick fade out

        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);

        oscillator.start();
        oscillator.stop(audioCtx.currentTime + 0.1); // Stop after 0.1 seconds
    } catch (e) {
        console.log("Audio not supported or blocked");
    }
}

// 1. Declare variables ONLY ONCE
let html5QrCode = null;
let isProcessing = false;

const scanInput = document.getElementById('restock_scan');
const manualSelect = document.getElementById('manual_select');
const listBody = document.getElementById('restock-list');
const submitBtn = document.getElementById('submit-btn');
const emptyState = document.getElementById('empty-state');
const itemCountDisplay = document.getElementById('item-count');

// 2. Optimized Camera Logic
async function startCamera() {
    // Show Modal
    const modal = document.getElementById('camera-modal');
    modal.classList.remove('hidden');
    
    // Ensure reader is clean
    const readerDiv = document.getElementById('reader');
    readerDiv.innerHTML = ""; 

    // Wait 200ms for UI to settle
    setTimeout(async () => {
        try {
            if (!html5QrCode) {
                const formatsToSupport = [
                    Html5QrcodeSupportedFormats.EAN_13,
                    Html5QrcodeSupportedFormats.EAN_8,
                    Html5QrcodeSupportedFormats.UPC_A,
                    Html5QrcodeSupportedFormats.CODE_128
                ];
                html5QrCode = new Html5Qrcode("reader", { verbose: false, formatsToSupport: formatsToSupport });
            }

            const config = { fps: 25, qrbox: { width: 280, height: 180 } };

            await html5QrCode.start(
                { facingMode: "environment" }, 
                config,
                (decodedText) => {
                    // --- THE DUPLICATE GUARD LOGIC ---
                    const now = Date.now();
                    
                    // If the same barcode is seen within 2.5 seconds, do nothing
                    if (decodedText === lastResult && (now - lastTime) < 2500) {
                        return; 
                    }

                    // Log new scan
                    lastResult = decodedText;
                    lastTime = now;

                    // Execute correct function based on which page we are on
                    if (typeof fetchProduct === 'function') fetchProduct(decodedText); 
                    else if (typeof fetchItem === 'function') fetchItem(decodedText);

                    // Immediate feedback
                    playScannerBeep(); 
                    if (navigator.vibrate) navigator.vibrate(80);
                }
            );
        } catch (err) {
            console.error("Camera Error:", err);
            alert("Camera blocked. Please ensure you are on HTTPS or localhost.");
            stopCamera();
        }
    }, 200); 
}

// Ensure lastResult is cleared when the camera closes
function stopCamera() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('camera-modal').classList.add('hidden');
            lastResult = ""; // Reset memory
        }).catch(() => {
            document.getElementById('camera-modal').classList.add('hidden');
            lastResult = "";
        });
    }
}

    // UPDATE: Update the 'memory' with this new scan
    lastResult = decodedText;
    lastTime = now;

    // ACTION: Add to cart/list and beep
    // Note: If you're on pos.php, use fetchProduct. 
    // If you're on bulk_restock.php, use fetchItem.
    if(typeof fetchProduct === 'function') fetchProduct(decodedText); 
    else if(typeof fetchItem === 'function') fetchItem(decodedText);

    // Beep and Vibrate
    playScannerBeep(); 
    if (navigator.vibrate) navigator.vibrate(80);
}
            );
        } catch (err) {
            console.error("Camera Error:", err);
            alert("Could not access camera. Ensure you are using HTTPS or the localhost bypass.");
            stopCamera();
        }
    }, 200); 
}

// 3. Close Camera Logic
function stopCamera() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('camera-modal').classList.add('hidden');
        }).catch(() => {
            document.getElementById('camera-modal').classList.add('hidden');
        });
    } else {
        document.getElementById('camera-modal').classList.add('hidden');
    }
}

// 4. Data Fetching Logic (ONE version only)
function fetchItem(barcode) {
    if (isProcessing) return; 
    isProcessing = true;

    console.log("Searching for barcode: " + barcode);
    
    fetch(`actions/fetch_product.php?barcode=${barcode}`)
        .then(response => {
            if (!response.ok) throw new Error('Path error');
            return response.json();
        })
        .then(data => {
            if (data.error) {
                alert("Error: " + data.error);
            } else {
                addItemToList(data);
            }
            // Cooldown 1.2 seconds to prevent accidental double-scan
            setTimeout(() => { isProcessing = false; }, 1200);
        })
        .catch(err => {
            console.error("Fetch Error:", err);
            isProcessing = false;
        });
}

// 5. UI Updating (Add to the visual list)
function addItemToList(item) {
    const existingRow = document.getElementById(`row-${item.id}`);

    if (existingRow) {
        let input = existingRow.querySelector('input[name="quantities[]"]');
        input.value = parseInt(input.value) + 1;
        // Briefly flash yellow to show update
        existingRow.classList.add('bg-yellow-100');
        setTimeout(() => existingRow.classList.remove('bg-yellow-100'), 400);
        return;
    }

    if(emptyState) emptyState.classList.add('hidden');
    
    submitBtn.disabled = false;
    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');

    const row = document.createElement('tr');
    row.id = `row-${item.id}`;
    row.className = "hover:bg-blue-50 border-b transition-all duration-300";
    row.innerHTML = `
        <td class="px-6 py-4">
            <div class="font-bold text-gray-800 text-sm">${item.product_name}</div>
            <div class="text-[10px] text-gray-400 font-mono tracking-tighter">${item.barcode}</div>
            <input type="hidden" name="product_ids[]" value="${item.id}">
        </td>
        <td class="px-6 py-4 text-xs font-bold text-gray-500">${item.stock_quantity}</td>
        <td class="px-6 py-4">
            <input type="number" name="quantities[]" value="1" min="1" 
                class="w-24 p-2 border border-blue-200 rounded-lg text-kwikBlue font-black text-center focus:ring-2 focus:ring-blue-100 outline-none">
        </td>
        <td class="px-6 py-4 text-right">
            <button type="button" onclick="removeRow(${item.id})" class="text-kwikRed hover:scale-125 transition-transform"><i class="fa-solid fa-circle-xmark text-lg"></i></button>
        </td>
    `;
    listBody.prepend(row); 
    updateCount();
}

// 6. Helpers
function removeRow(id) {
    const el = document.getElementById(`row-${id}`);
    if(el) el.remove();
    updateCount();
}

function updateCount() {
    const count = listBody.children.length;
    if(itemCountDisplay) itemCountDisplay.innerText = count;
    if (count === 0) {
        if(emptyState) emptyState.classList.remove('hidden');
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }
}

// Laser Scanner input handler
scanInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        fetchItem(scanInput.value);
        scanInput.value = '';
    }
});

// Manual Dropdown handler
manualSelect.addEventListener('change', () => {
    if (manualSelect.value) {
        fetchItem(manualSelect.value);
        manualSelect.selectedIndex = 0;
    }
});
</script>

<?php include 'includes/footer.php'; ?>