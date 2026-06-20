<?php ob_start(); ?>

<div class="container">
    <h1 class="page-title">Submit KYC Verification</h1>
    
    <div class="auth-card" style="max-width: 700px; margin: 0 auto;">
        <form method="POST" action="/kyc/submit" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            
            <!-- Personal Information -->
            <h3 style="margin-bottom: 1rem; font-size: 1.125rem; font-weight: 700;">Personal Information</h3>
            <input type="hidden" name="level" value="basic">
            <div class="form-grid" style="grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
                <div class="form-group">
                    <label for="firstName">First Name *</label>
                    <input type="text" id="firstName" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="middleName">Middle Name</label>
                    <input type="text" id="middleName" name="middle_name" class="form-control">
                </div>
                <div class="form-group">
                    <label for="lastName">Last Name *</label>
                    <input type="text" id="lastName" name="last_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="dateOfBirth">Date of Birth *</label>
                    <input type="date" id="dateOfBirth" name="date_of_birth" class="form-control" max="<?= date('Y-m-d', strtotime('-18 years')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="nationality">Nationality *</label>
                    <select id="nationality" name="nationality" class="form-control" required>
                        <option value="">Select your nationality</option>
                        <?php foreach (['United States', 'Canada', 'United Kingdom', 'Germany', 'France', 'Australia', 'Japan'] as $country): ?>
                            <option value="<?= e($country) ?>"><?= e($country) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="countryOfResidence">Country of Residence *</label>
                    <select id="countryOfResidence" name="country_of_residence" class="form-control" required>
                        <option value="">Select your country</option>
                        <?php foreach (['United States', 'Canada', 'United Kingdom', 'Germany', 'France', 'Australia', 'Japan'] as $country): ?>
                            <option value="<?= e($country) ?>"><?= e($country) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="addressLine1">Address Line 1 *</label>
                    <input type="text" id="addressLine1" name="address_line1" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="addressLine2">Address Line 2</label>
                    <input type="text" id="addressLine2" name="address_line2" class="form-control">
                </div>
                <div class="form-group">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="stateProvince">State/Province</label>
                    <input type="text" id="stateProvince" name="state_province" class="form-control">
                </div>
                <div class="form-group">
                    <label for="postalCode">Postal Code *</label>
                    <input type="text" id="postalCode" name="postal_code" class="form-control" required>
                </div>
            </div>

            <!-- ID Document -->
            <h3 style="margin: 2rem 0 1rem; font-size: 1.125rem; font-weight: 700;">Identity Document</h3>
            <div class="form-grid" style="grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
                <div class="form-group">
                    <label for="idType">ID Type *</label>
                    <select id="idType" name="id_document_type" class="form-control" required>
                        <option value="">Select ID type</option>
                        <option value="passport">Passport</option>
                        <option value="driver_license">Driver's License</option>
                        <option value="national_id">National ID Card</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="idFront">Front of ID Document *</label>
                    <input type="file" id="idFront" name="id_document_front" class="form-control" accept="image/*" required>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label for="idBack">Back of ID Document *</label>
                    <input type="file" id="idBack" name="id_document_back" class="form-control" accept="image/*" required>
                </div>
            </div>

            <!-- Face Verification -->
            <h3 style="margin: 2rem 0 1rem; font-size: 1.125rem; font-weight: 700;">Face Verification</h3>
            <div class="form-group" style="text-align: center;">
                <label>Take a Selfie *</label>
                <video id="video" autoplay playsinline style="width: 100%; max-width: 400px; border-radius: var(--radius); margin: 1rem 0; display: none;"></video>
                <canvas id="canvas" style="display: none;"></canvas>
                <div id="preview" style="width: 100%; max-width: 400px; height: 300px; margin: 1rem auto; background: var(--bg-secondary); border-radius: var(--radius); display: flex; align-items: center; justify-content: center;">
                    <span style="color: var(--text-muted);">📷 No photo taken yet</span>
                </div>
                <input type="hidden" id="selfieData" name="selfie">
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button type="button" id="startCamera" class="btn btn-secondary">Start Camera</button>
                    <button type="button" id="captureBtn" class="btn btn-primary" disabled>Capture Photo</button>
                    <button type="button" id="retakeBtn" class="btn btn-secondary" disabled>Retake</button>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 2rem;">
                Submit KYC Application
            </button>
        </form>
    </div>
</div>

<script>
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const preview = document.getElementById('preview');
const selfieData = document.getElementById('selfieData');
const startCamera = document.getElementById('startCamera');
const captureBtn = document.getElementById('captureBtn');
const retakeBtn = document.getElementById('retakeBtn');
let stream;

startCamera.addEventListener('click', async () => {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: true });
        video.srcObject = stream;
        video.style.display = 'block';
        preview.style.display = 'none';
        startCamera.disabled = true;
        captureBtn.disabled = false;
    } catch (err) {
        alert('Camera access denied. Please allow camera access.');
    }
});

captureBtn.addEventListener('click', () => {
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    selfieData.value = canvas.toDataURL('image/jpeg');
    
    const img = document.createElement('img');
    img.src = selfieData.value;
    img.style.width = '100%';
    img.style.borderRadius = 'var(--radius)';
    preview.innerHTML = '';
    preview.appendChild(img);
    preview.style.display = 'flex';
    video.style.display = 'none';
    stream.getTracks().forEach(track => track.stop());
    captureBtn.disabled = true;
    retakeBtn.disabled = false;
});

retakeBtn.addEventListener('click', () => {
    startCamera.click();
    retakeBtn.disabled = true;
});
</script>

<?php
$content = ob_get_clean();
echo $content;
