<?php
include '../includes/db.php';

if (isset($_POST['id']) && isset($_POST['quantity'])) {
    $id = intval($_POST['id']);
    $qty = intval($_POST['quantity']);

    $sql = "UPDATE products SET stock_quantity = stock_quantity + $qty WHERE id = $id";
    
    if ($conn->query($sql)) {
        header("Location: ../inventory.php?msg=Stock Updated");
    }
}
?>

<script>
let html5QrCode;
const scanInput = document.getElementById('restock_scan');
const manualSelect = document.getElementById('manual_select');
const listBody = document.getElementById('restock-list');
const submitBtn = document.getElementById('submit-btn');
const emptyState = document.getElementById('empty-state');
const itemCountDisplay = document.getElementById('item-count');

// 1. LASER SCANNER LOGIC
scanInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        console.log("Scanner input detected:", scanInput.value);
        fetchItem(scanInput.value);
        scanInput.value = '';
    }
});

// 2. MANUAL SELECT LOGIC
manualSelect.addEventListener('change', () => {
    if (manualSelect.value) {
        console.log("Manual selection detected:", manualSelect.value);
        fetchItem(manualSelect.value);
        manualSelect.selectedIndex = 0;
    }
});

// 3. CAMERA LOGIC
function startCamera() {
    document.getElementById('camera-modal').classList.remove('hidden');
    html5QrCode = new Html5Qrcode("reader");
    html5QrCode.start(
        { facingMode: "environment" }, 
        { fps: 15, qrbox: { width: 250, height: 150 } },
        (decodedText) => {
            console.log("Camera Scanned:", decodedText);
            fetchItem(decodedText);
            new Audio('https://assets.mixkit.co/active_storage/sfx/221/221-preview.mp3').play();
        }
    ).catch(err => {
        alert("Camera Error: " + err);
        stopCamera();
    });
}

function stopCamera() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('camera-modal').classList.add('hidden');
        }).catch(() => {
            document.getElementById('camera-modal').classList.add('hidden');
        });
    }
}

// 4. DATA FETCHING (The "Bridge")
function fetchItem(barcode) {
    console.log("Fetching item data for barcode:", barcode);
    
    fetch(`actions/fetch_product.php?barcode=${barcode}`)
        .then(res => {
            if (!res.ok) throw new Error('Network response was not ok');
            return res.json();
        })
        .then(data => {
            console.log("Server Response:", data);
            if (data.error) {
                alert(data.error);
            } else {
                addItemToList(data);
            }
        })
        .catch(err => {
            console.error("Critical Fetch Error:", err);
            alert("System Error: Could not reach the database. Check if actions/fetch_product.php exists.");
        });
}

// 5. UI UPDATING
function addItemToList(item) {
    console.log("Adding item to table:", item.product_name);
    
    if (document.getElementById(`row-${item.id}`)) {
        let input = document.querySelector(`#row-${item.id} input[name="quantities[]"]`);
        input.value = parseInt(input.value) + 1;
        return;
    }

    if(emptyState) emptyState.classList.add('hidden');
    
    submitBtn.disabled = false;
    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');

    const row = document.createElement('tr');
    row.id = `row-${item.id}`;
    row.className = "hover:bg-blue-50 border-b";
    row.innerHTML = `
        <td class="px-6 py-4">
            <div class="font-bold text-gray-800">${item.product_name}</div>
            <div class="text-[10px] text-gray-400 font-mono">${item.barcode}</div>
            <input type="hidden" name="product_ids[]" value="${item.id}">
        </td>
        <td class="px-6 py-4 text-sm font-bold text-gray-500">${item.stock_quantity}</td>
        <td class="px-6 py-4">
            <input type="number" name="quantities[]" value="1" min="1" 
                class="w-24 p-2 border border-blue-200 rounded-lg text-kwikBlue font-black text-center outline-none">
        </td>
        <td class="px-6 py-4 text-right">
            <button type="button" onclick="this.closest('tr').remove(); updateCount();" class="text-kwikRed font-bold">✕</button>
        </td>
    `;
    listBody.prepend(row);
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
</script>