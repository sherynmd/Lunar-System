<?php
require_once 'admin_auth_staff.php';
require_once dirname(__DIR__) . '/includes/orders.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$found = null;
$error = '';
$code = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim((string)($_POST['code'] ?? ''));

    try {
        $match = findByScan($code);
        $row = $match ? qrRecord(...$match) : null;

        if (!$row) {
            $error = 'Code not found. Check the code and try again.';
        } elseif (isset($_POST['redeem'])) {
            redeem($match[0], $match[1], $_SESSION['user_id']);

            flashAndGo('admin_scan.php', $match[0] === 'ticket'
                ? $row['code'] . ' accepted. Let the guests in.'
                : $row['code'] . ' accepted. The order is completed and stock was updated.');
        } else {
            $found = ['type' => $match[0], 'row' => $row, 'problem' => redeemProblem($match[0], $row)];
        }
    } catch (BookingError $problem) {
        $error = $problem->getMessage();
    } catch (PDOException $problem) {
        error_log($problem->getMessage());
        $error = 'The code could not be checked.';
    }
}

adminHeader('Scan QR', 'Check tickets and food orders');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($found): $row = $found['row']; ?>
    <section class="panel scan-result <?= $found['problem'] ? 'problem' : '' ?>">
        <h2><?= e($row['code']) ?>: <?= e($found['problem'] ?: 'Valid') ?></h2>
        <p><?= e($row['contact_name']) ?> (<?= e($row['contact_email']) ?>)</p>
        <ul>
            <?php foreach ($row['lines'] as $line): ?>
                <li><?= e($line) ?></li>
            <?php endforeach; ?>
            <li>Total: ₱<?= number_format($row['total'], 2) ?></li>
        </ul>

        <?php if ($found['type'] === 'ticket' && $row['event_date'] !== date('Y-m-d')): ?>
            <div class="alert alert-error">Check the date: this ticket is for <?= e(date('M d, Y', strtotime($row['event_date']))) ?>, not today.</div>
        <?php endif; ?>

        <?php if (!$found['problem']): ?>
            <form method="POST" class="form-actions">
                <input type="hidden" name="code" value="<?= e($code) ?>">
                <button type="submit" name="redeem" class="btn">
                    <?= $found['type'] === 'ticket' ? 'Accept ticket' : 'Hand over order' ?>
                </button>
                <a href="admin_scan.php" class="btn light">Scan another</a>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<div class="scan-grid">
    <section class="panel">
        <h2>Scan with a camera</h2>
        <p>The camera works on this computer (localhost) or on an https website. Otherwise, use a photo.</p>
        <button type="button" class="btn" id="startCamera">Start camera</button>
        <video id="camera" muted playsinline></video>
        <p class="hint" id="scanStatus" role="status"></p>

        <div class="field">
            <label for="photo">Or take or choose a photo of the QR code</label>
            <input type="file" id="photo" accept="image/*" capture="environment">
        </div>
    </section>

    <section class="panel">
        <h2>Type the code</h2>
        <p>Use the booking code, for example TKT-0001 or ORD-0001.</p>
        <form method="POST" id="lookupForm">
            <div class="field">
                <label for="code">Booking code</label>
                <input id="code" name="code" required maxlength="80" autocomplete="off">
            </div>
            <div class="form-actions" style="margin-top:14px">
                <button type="submit" name="lookup" class="btn">Check code</button>
            </div>
        </form>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
const video = document.getElementById('camera');
const statusText = document.getElementById('scanStatus');
const canvas = document.createElement('canvas');
const context = canvas.getContext('2d', { willReadFrequently: true });
let stream = null;

function say(text) { statusText.textContent = text; }

function readerReady() {
    if (typeof jsQR === 'function') return true;
    say('The QR reader did not load. Check the internet connection, or type the code.');
    return false;
}

// Returns the text of a QR code in an image or video frame
function decode(source, width, height) {
    const scale = Math.min(1, 1000 / Math.max(width, height));
    canvas.width = Math.round(width * scale);
    canvas.height = Math.round(height * scale);
    context.drawImage(source, 0, 0, canvas.width, canvas.height);
    const image = context.getImageData(0, 0, canvas.width, canvas.height);
    const result = jsQR(image.data, image.width, image.height);
    return result ? result.data : '';
}

function useCode(text) {
    stopCamera();
    document.getElementById('code').value = text;
    say('Code found. Checking...');
    document.getElementById('lookupForm').requestSubmit();
}

function stopCamera() {
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    video.style.display = 'none';
    document.getElementById('startCamera').textContent = 'Start camera';
}

function tick() {
    if (!stream) return;
    if (video.videoWidth) {
        const text = decode(video, video.videoWidth, video.videoHeight);
        if (text.startsWith('LUNAR:')) return useCode(text);
    }
    setTimeout(tick, 200);
}

document.getElementById('startCamera').addEventListener('click', async function () {
    if (stream) { stopCamera(); say(''); return; }
    if (!readerReady()) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        say('This browser cannot open the camera here. Use a photo instead.');
        return;
    }

    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        video.srcObject = stream;
        video.style.display = 'block';
        await video.play();
        this.textContent = 'Stop camera';
        say('Point the camera at the QR code.');
        tick();
    } catch (error) {
        stopCamera();
        say('The camera could not be opened. Allow camera access, or use a photo.');
    }
});

document.getElementById('photo').addEventListener('change', function () {
    const file = this.files[0];
    if (!file || !readerReady()) return;

    const image = new Image();
    image.onload = function () {
        const text = decode(image, image.naturalWidth, image.naturalHeight);
        URL.revokeObjectURL(image.src);
        if (text.startsWith('LUNAR:')) useCode(text);
        else say('No Lunar QR code was found in that photo. Try a closer, sharper one.');
    };
    image.onerror = () => say('That file is not a picture.');
    image.src = URL.createObjectURL(file);
    this.value = '';
});
</script>
<?php adminFooter(); ?>
