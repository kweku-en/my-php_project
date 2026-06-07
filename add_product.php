<?php 
include 'includes/db.php'; 
include 'includes/header.php'; 

if ($_SESSION['role'] !== 'admin') {
    // If not admin, send them back to inventory with a message
    header("Location: inventory.php?error=unauthorized");
    exit;
}

// Restriction: Only Admin can add products
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: inventory.php");
    exit;
}
?>

<!-- Include the Camera Library -->
<script src="assets/js/html5-qrcode.min.js"></script>

<div class="max-w-4xl mx-auto px-4 md:px-0">
    <div class="mb-6">
        <a href="inventory.php" class="text-kwikBlue text-sm font-bold hover:underline">← Back to Inventory</a>
        <h2 class="text-3xl font-black text-kwikDark mt-2">Register New Product</h2>
        <p class="text-gray-500">Scan a manufacturer barcode to auto-fill the ID.</p>
    </div>

<!-- Error/Success Alerts -->
<?php if(isset($_GET['error'])): ?>
    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-sm">
        <div class="flex items-center">
            <span class="text-xl mr-3">🚫</span>
            <div>
                <p class="font-bold">Cannot Register Product</p>
                <p class="text-sm">
                    <?php 
                        if($_GET['error'] == 'exists') echo "This barcode is already assigned to another product in your shop.";
                        else echo "An internal error occurred. Please check all fields and try again.";
                    ?>
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

    <form action="actions/save_product.php" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-20">
        <div class="p-4 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-8">
            
            <!-- BARCODE SECTION -->
            <div class="md:col-span-2 bg-blue-50 p-4 md:p-6 rounded-xl border-2 border-dashed border-kwikBlue">
                <label class="block text-xs font-bold text-kwikBlue uppercase tracking-widest mb-2">Manufacturer Barcode</label>
                <div class="flex gap-2">
                    <input type="text" name="barcode" id="barcode_input" required autofocus
                        placeholder="Scan or type barcode..."
                        class="flex-1 bg-white p-3 md:p-4 border-2 border-kwikBlue rounded-lg text-lg md:text-2xl font-mono focus:ring-4 focus:ring-blue-100 outline-none">
                    
                    <!-- Camera Toggle Button -->
                    <button type="button" onclick="startCamera()" class="bg-kwikBlue text-white px-4 md:px-6 rounded-lg hover:bg-blue-700 transition flex items-center justify-center shadow-lg">
                        <span class="text-2xl">📷</span>
                    </button>
                </div>
                <p class="mt-2 text-xs text-blue-400 italic">Click the camera icon to scan using your phone.</p>
            </div>

            <!-- Basic Info -->
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Product Full Name</label>
                <input type="text" name="product_name" required placeholder="e.g. Blue Band Margarine 250g"
                    class="w-full p-3 border border-gray-200 rounded-lg focus:border-kwikBlue outline-none bg-gray-50">
            </div>

            <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Product Image</label>
                    <input type="file" name="product_image" accept="image/*" 
                    class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-kwikBlue file:text-white hover:file:bg-blue-700">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Category</label>
                <select name="category_id" required class="w-full p-3 border border-gray-200 rounded-lg focus:border-kwikBlue outline-none bg-white">
                    <option value="">Select Category...</option>
                    <?php 
                    $cats = $conn->query("SELECT * FROM categories");
                    while($c = $cats->fetch_assoc()) echo "<option value='".$c['id']."'>".$c['category_name']."</option>";
                    ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Supplier (Optional)</label>
                <input type="text" name="supplier" placeholder="e.g. Unilever Ghana"
                    class="w-full p-3 border border-gray-200 rounded-lg focus:border-kwikBlue outline-none bg-gray-50">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Expiry Date (Optional)</label>
                <input type="date" name="expiry_date" class="w-full p-3 border border-gray-200 rounded-lg focus:border-kwikBlue outline-none bg-gray-50">
            </div>

            <!-- Pricing -->
            <div class="bg-gray-50 p-4 rounded-xl border border-gray-100">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Cost Price (Buying)</label>
                <div class="relative">
                    <span class="absolute left-3 top-3 text-gray-400 font-bold">GH₵</span>
                    <input type="number" step="0.01" name="cost_price" required placeholder="0.00"
                        class="w-full pl-14 p-3 border border-gray-200 rounded-lg focus:border-kwikBlue outline-none">
                </div>
            </div>

            <div class="bg-emerald-50 p-4 rounded-xl border border-emerald-100">
                <label class="block text-xs font-bold text-kwikTeal uppercase mb-2">Selling Price (Retail)</label>
                <div class="relative">
                    <span class="absolute left-3 top-3 text-kwikTeal font-bold">GH₵</span>
                    <input type="number" step="0.01" name="selling_price" required placeholder="0.00"
                        class="w-full pl-14 p-3 border border-emerald-200 rounded-lg focus:border-kwikTeal outline-none font-bold text-kwikTeal">
                </div>
            </div>

            <!-- Initial Stock -->
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Initial Stock Quantity</label>
                <input type="number" name="stock_quantity" value="0" required
                    class="w-full p-3 border border-gray-200 rounded-lg focus:border-kwikBlue outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-kwikAmber uppercase mb-2">Low Stock Alert Level</label>
                <input type="number" name="reorder_level" value="10" required
                    class="w-full p-3 border border-kwikAmber rounded-lg outline-none">
            </div>

        </div>

        <div class="p-4 md:p-8 bg-gray-50 border-t border-gray-100 flex justify-end">
            <button type="submit" class="w-full md:w-auto bg-kwikBlue text-white px-12 py-4 rounded-xl font-black text-lg shadow-lg hover:bg-blue-700 transition-all">
                REGISTER PRODUCT
            </button>
        </div>
    </form>
</div>

<!-- CAMERA SCANNER MODAL -->
<div id="camera-modal" class="fixed inset-0 z-[60] hidden bg-black bg-opacity-90 flex flex-col items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl overflow-hidden shadow-2xl">
        <div class="p-4 border-b flex justify-between items-center">
            <h3 class="font-bold text-gray-800">Scan New Barcode</h3>
            <button type="button" onclick="stopCamera()" class="text-kwikRed font-black text-2xl p-2">✕</button>
        </div>
        <div id="reader" class="w-full"></div>
        <div class="p-6 bg-gray-50 text-center">
            <p class="text-xs text-gray-500 italic">Point the camera at the product's barcode</p>
        </div>
    </div>
</div>

<script>
let html5QrCode;

function startCamera() {
    document.getElementById('camera-modal').classList.remove('hidden');
    
    // 1. Optimize: Look only for supermarket barcodes
    const formatsToSupport = [
        Html5QrcodeSupportedFormats.EAN_13,
        Html5QrcodeSupportedFormats.EAN_8,
        Html5QrcodeSupportedFormats.UPC_A,
        Html5QrcodeSupportedFormats.CODE_128
    ];

    html5QrCode = new Html5Qrcode("reader", { 
        verbose: false, 
        formatsToSupport: formatsToSupport 
    });

    const config = { 
        fps: 25, 
        qrbox: { width: 280, height: 180 },
        aspectRatio: 1.0 
    };

    html5QrCode.start(
        { facingMode: "environment" }, 
        config,
        (decodedText) => {
            // SUCCESS LOGIC:
            // 1. Put the code in the input field
            document.getElementById('barcode_input').value = decodedText;
            
            // 2. Feedback (Sound & Vibration)
            new Audio('https://assets.mixkit.co/active_storage/sfx/221/221-preview.mp3').play();
            if (navigator.vibrate) navigator.vibrate(100);
            
            // 3. Close the camera
            stopCamera();
            
            // 4. Check if this barcode already exists in the database
            checkExistingProduct(decodedText);
        }
    ).catch(err => {
        console.error("Camera Start Error:", err);
        stopCamera();
    });
}


let isProcessing = false;

function fetchItem(barcode) {
    if (isProcessing) return; // Skip if we are already handling a scan
    isProcessing = true;

    fetch(`actions/fetch_product.php?barcode=${barcode}`)
        .then(res => res.json())
        .then(data => {
            if (!data.error) {
                addItemToList(data);
            }
            // Wait 1.5 seconds before allowing the next scan
            setTimeout(() => { isProcessing = false; }, 1500);
        })
        .catch(err => {
            isProcessing = false;
        });
}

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

function checkExistingProduct(barcode) {
    // We use the same fetch logic we used for the POS
    fetch(`actions/fetch_product.php?barcode=${barcode}`)
        .then(res => res.json())
        .then(data => {
            if (!data.error) {
                // If data.error is NOT present, it means a product was found!
                alert(`⚠️ ATTENTION: This product is already registered!\n\nProduct: ${data.product_name}\nCurrent Stock: ${data.stock_quantity}\n\nRedirecting you to the Inventory page...`);
                
                // Optional: Redirect them to inventory so they can just use "Restock"
                window.location.href = `inventory.php?search=${barcode}`;
            } else {
                // Product is new! Move cursor to the Name field automatically
                document.getElementsByName('product_name')[0].focus();
            }
        })
        .catch(err => console.error("Check failed", err));
}
</script>

<?php include 'includes/footer.php'; ?>