/**
 * Patrol Scan - QR Code Scanner and Checkpoint Validation
 */

let html5QrCode = null;
let currentCheckpoint = null;
let currentRouteCheckpointId = null;
let photoStream = null;
let capturedPhotoBlob = null;
let currentPosition = null;
let signaturePad = null;
let isDrawing = false;

// DOM Elements
const checkpointModal = document.getElementById('checkpointModal');
const completeModal = document.getElementById('completeModal');
const progressBar = document.getElementById('progressBar');
const progressText = document.getElementById('progressText');
const btnComplete = document.getElementById('btnComplete');

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initQrScanner();
    initModalHandlers();
    initPhotoCapture();
    initCompleteModal();
    requestGeolocation();
});

/**
 * Initialize QR Code Scanner
 */
function initQrScanner() {
    html5QrCode = new Html5Qrcode("qr-reader");

    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };

    html5QrCode.start(
        { facingMode: "environment" },
        config,
        onQrCodeSuccess,
        onQrCodeError
    ).catch(err => {
        console.error("Erreur démarrage caméra:", err);
        showToast("Erreur d'accès à la caméra. Vérifiez les permissions.", "error");
    });
}

/**
 * Handle successful QR code scan
 */
async function onQrCodeSuccess(decodedText, decodedResult) {
    // Pause scanner
    html5QrCode.pause();

    try {
        const response = await fetch(validateQrUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ qrToken: decodedText })
        });

        const result = await response.json();

        if (result.success) {
            currentCheckpoint = result.checkpoint;
            currentRouteCheckpointId = result.routeCheckpointId;
            showCheckpointModal(result.checkpoint);
        } else {
            showToast(result.error, 'error');
            // Resume scanner after delay
            setTimeout(() => {
                html5QrCode.resume();
            }, 2000);
        }
    } catch (error) {
        console.error('Erreur validation QR:', error);
        showToast('Erreur de communication avec le serveur', 'error');
        setTimeout(() => {
            html5QrCode.resume();
        }, 2000);
    }
}

/**
 * Handle QR code scan errors (silent)
 */
function onQrCodeError(errorMessage) {
    // Ignore scan errors (no QR found)
}

/**
 * Show checkpoint modal with details
 */
function showCheckpointModal(checkpoint) {
    document.getElementById('modalOrder').textContent = checkpoint.sequenceOrder;
    document.getElementById('modalLabel').textContent = checkpoint.label;
    document.getElementById('modalType').textContent = checkpoint.typeLabel;
    document.getElementById('modalType').className = 'checkpoint-type type-' + checkpoint.type;

    if (checkpoint.instructions) {
        document.getElementById('instructionsSection').style.display = 'block';
        document.getElementById('modalInstructions').textContent = checkpoint.instructions;
    } else {
        document.getElementById('instructionsSection').style.display = 'none';
    }

    // Reset form
    document.getElementById('hasAnomaly').checked = false;
    document.getElementById('anomalyDetails').style.display = 'none';
    document.getElementById('anomalyDescription').value = '';
    resetPhotoCapture();

    checkpointModal.classList.add('active');
}

/**
 * Initialize modal handlers
 */
function initModalHandlers() {
    // Close modal
    document.getElementById('modalClose').addEventListener('click', closeCheckpointModal);
    document.getElementById('btnCancelScan').addEventListener('click', closeCheckpointModal);

    // Anomaly toggle
    document.getElementById('hasAnomaly').addEventListener('change', function() {
        document.getElementById('anomalyDetails').style.display = this.checked ? 'block' : 'none';
    });

    // Validate scan
    document.getElementById('btnValidateScan').addEventListener('click', saveScan);

    // Close modal on overlay click
    checkpointModal.addEventListener('click', function(e) {
        if (e.target === checkpointModal) {
            closeCheckpointModal();
        }
    });
}

/**
 * Close checkpoint modal and resume scanner
 */
function closeCheckpointModal() {
    checkpointModal.classList.remove('active');
    stopPhotoStream();
    currentCheckpoint = null;
    currentRouteCheckpointId = null;
    capturedPhotoBlob = null;

    // Resume scanner
    setTimeout(() => {
        html5QrCode.resume();
    }, 500);
}

/**
 * Initialize photo capture functionality
 */
function initPhotoCapture() {
    const btnStartCamera = document.getElementById('btnStartCamera');
    const btnCapture = document.getElementById('btnCapture');
    const btnRetake = document.getElementById('btnRetake');

    btnStartCamera.addEventListener('click', startPhotoCamera);
    btnCapture.addEventListener('click', capturePhoto);
    btnRetake.addEventListener('click', retakePhoto);
}

/**
 * Start photo camera
 */
async function startPhotoCamera() {
    try {
        const video = document.getElementById('photoPreview');
        const placeholder = document.getElementById('photoPlaceholder');
        const btnStartCamera = document.getElementById('btnStartCamera');
        const btnCapture = document.getElementById('btnCapture');

        photoStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } }
        });

        video.srcObject = photoStream;
        video.style.display = 'block';
        placeholder.style.display = 'none';
        btnStartCamera.style.display = 'none';
        btnCapture.style.display = 'inline-flex';
    } catch (error) {
        console.error('Erreur accès caméra:', error);
        showToast("Impossible d'accéder à la caméra", 'error');
    }
}

/**
 * Capture photo from video stream
 */
function capturePhoto() {
    const video = document.getElementById('photoPreview');
    const canvas = document.getElementById('photoCanvas');
    const capturedImg = document.getElementById('capturedPhoto');
    const btnCapture = document.getElementById('btnCapture');
    const btnRetake = document.getElementById('btnRetake');

    // Set canvas size to video size
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    // Draw video frame to canvas
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0);

    // Convert to blob
    canvas.toBlob(function(blob) {
        capturedPhotoBlob = blob;
        capturedImg.src = URL.createObjectURL(blob);
        capturedImg.style.display = 'block';
    }, 'image/jpeg', 0.8);

    // Stop video and show captured image
    stopPhotoStream();
    video.style.display = 'none';
    btnCapture.style.display = 'none';
    btnRetake.style.display = 'inline-flex';
}

/**
 * Retake photo
 */
function retakePhoto() {
    const capturedImg = document.getElementById('capturedPhoto');
    const btnRetake = document.getElementById('btnRetake');

    capturedImg.style.display = 'none';
    capturedPhotoBlob = null;
    btnRetake.style.display = 'none';

    startPhotoCamera();
}

/**
 * Reset photo capture UI
 */
function resetPhotoCapture() {
    const video = document.getElementById('photoPreview');
    const capturedImg = document.getElementById('capturedPhoto');
    const placeholder = document.getElementById('photoPlaceholder');
    const btnStartCamera = document.getElementById('btnStartCamera');
    const btnCapture = document.getElementById('btnCapture');
    const btnRetake = document.getElementById('btnRetake');

    stopPhotoStream();
    video.style.display = 'none';
    capturedImg.style.display = 'none';
    placeholder.style.display = 'flex';
    btnStartCamera.style.display = 'inline-flex';
    btnCapture.style.display = 'none';
    btnRetake.style.display = 'none';
    capturedPhotoBlob = null;
}

/**
 * Stop photo stream
 */
function stopPhotoStream() {
    if (photoStream) {
        photoStream.getTracks().forEach(track => track.stop());
        photoStream = null;
    }
}

/**
 * Request geolocation
 */
function requestGeolocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                currentPosition = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy
                };
            },
            (error) => {
                console.warn('Géolocalisation non disponible:', error);
            },
            { enableHighAccuracy: true }
        );
    }
}

/**
 * Save scan to server
 */
async function saveScan() {
    if (!currentCheckpoint) return;

    const btnValidate = document.getElementById('btnValidateScan');
    btnValidate.disabled = true;
    btnValidate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';

    const formData = new FormData();
    formData.append('checkpointId', currentCheckpoint.id);
    formData.append('routeCheckpointId', currentRouteCheckpointId);
    formData.append('hasAnomaly', document.getElementById('hasAnomaly').checked);
    formData.append('anomalyDescription', document.getElementById('anomalyDescription').value);

    if (currentPosition) {
        formData.append('latitude', currentPosition.latitude);
        formData.append('longitude', currentPosition.longitude);
        formData.append('accuracy', currentPosition.accuracy);
    }

    if (capturedPhotoBlob) {
        formData.append('photo', capturedPhotoBlob, 'checkpoint_photo.jpg');
    }

    try {
        const response = await fetch(saveScanUrl, {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Update UI
            updateProgress(result.progress);
            markCheckpointAsScanned(currentCheckpoint.id);
            showToast('Point de contrôle validé !', 'success');

            // Close modal
            checkpointModal.classList.remove('active');
            stopPhotoStream();
            currentCheckpoint = null;
            currentRouteCheckpointId = null;
            capturedPhotoBlob = null;

            // Check if complete
            if (result.progress.isComplete) {
                showCompleteModal();
            } else {
                // Resume scanner
                setTimeout(() => {
                    html5QrCode.resume();
                }, 500);
            }
        } else {
            showToast(result.error, 'error');
        }
    } catch (error) {
        console.error('Erreur sauvegarde:', error);
        showToast('Erreur lors de la sauvegarde', 'error');
    }

    btnValidate.disabled = false;
    btnValidate.innerHTML = '<i class="fas fa-check"></i> Valider le pointage';
}

/**
 * Update progress bar and text
 */
function updateProgress(progress) {
    scannedCount = progress.scanned;
    progressBar.style.width = progress.percentage + '%';
    progressText.textContent = `${progress.scanned} / ${progress.total} points scannés`;

    // Enable complete button if all scanned
    if (progress.isComplete) {
        btnComplete.disabled = false;
    }
}

/**
 * Mark checkpoint as scanned in UI
 */
function markCheckpointAsScanned(checkpointId) {
    const card = document.querySelector(`.checkpoint-card[data-checkpoint-id="${checkpointId}"]`);
    if (card) {
        card.classList.add('scanned');
        const status = card.querySelector('.checkpoint-card-status');
        if (status) {
            status.innerHTML = '<i class="fas fa-check-circle text-success"></i>';
        }
    }
}

/**
 * Initialize complete modal handlers
 */
function initCompleteModal() {
    btnComplete.addEventListener('click', showCompleteModal);
    document.getElementById('btnCancelComplete').addEventListener('click', hideCompleteModal);
    document.getElementById('btnConfirmComplete').addEventListener('click', completeRound);
    document.getElementById('btnClearSignature').addEventListener('click', clearSignature);

    completeModal.addEventListener('click', function(e) {
        if (e.target === completeModal) {
            hideCompleteModal();
        }
    });

    // Initialize signature pad
    initSignaturePad();
}

/**
 * Initialize signature pad
 */
function initSignaturePad() {
    const canvas = document.getElementById('signaturePad');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');

    // Set canvas size to match display size
    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width;
        canvas.height = rect.height;
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    }

    resizeCanvas();

    let lastX = 0;
    let lastY = 0;

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        if (e.touches) {
            return {
                x: e.touches[0].clientX - rect.left,
                y: e.touches[0].clientY - rect.top
            };
        }
        return {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top
        };
    }

    function startDrawing(e) {
        isDrawing = true;
        const pos = getPos(e);
        lastX = pos.x;
        lastY = pos.y;
        e.preventDefault();
    }

    function draw(e) {
        if (!isDrawing) return;
        e.preventDefault();

        const pos = getPos(e);
        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
        lastX = pos.x;
        lastY = pos.y;
    }

    function stopDrawing() {
        isDrawing = false;
    }

    // Mouse events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);

    // Touch events
    canvas.addEventListener('touchstart', startDrawing);
    canvas.addEventListener('touchmove', draw);
    canvas.addEventListener('touchend', stopDrawing);

    signaturePad = {
        canvas: canvas,
        ctx: ctx,
        isEmpty: function() {
            const pixelData = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
            for (let i = 3; i < pixelData.length; i += 4) {
                if (pixelData[i] > 0) return false;
            }
            return true;
        },
        clear: function() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        },
        toDataURL: function() {
            return canvas.toDataURL('image/png');
        }
    };
}

/**
 * Clear signature
 */
function clearSignature() {
    if (signaturePad) {
        signaturePad.clear();
    }
}

/**
 * Show complete modal
 */
function showCompleteModal() {
    // Pause scanner
    if (html5QrCode) {
        html5QrCode.pause();
    }
    completeModal.classList.add('active');

    // Reset signature pad
    if (signaturePad) {
        signaturePad.clear();
    }

    // Reset notes
    document.getElementById('roundNotes').value = '';
}

/**
 * Hide complete modal
 */
function hideCompleteModal() {
    completeModal.classList.remove('active');
    // Resume scanner if not all scanned
    if (scannedCount < totalCheckpoints && html5QrCode) {
        html5QrCode.resume();
    }
}

/**
 * Complete the round
 */
async function completeRound() {
    // Validate signature
    if (signaturePad && signaturePad.isEmpty()) {
        showToast('Veuillez signer pour clôturer la ronde', 'error');
        return;
    }

    const btnConfirm = document.getElementById('btnConfirmComplete');
    btnConfirm.disabled = true;
    btnConfirm.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Finalisation...';

    // Get signature data
    let signatureData = null;
    if (signaturePad && !signaturePad.isEmpty()) {
        signatureData = signaturePad.toDataURL();
    }

    try {
        const response = await fetch(completeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                notes: document.getElementById('roundNotes').value,
                signature: signatureData
            })
        });

        const result = await response.json();

        if (result.success) {
            showToast('Ronde clôturée avec succès !', 'success');
            // Stop QR scanner
            if (html5QrCode) {
                html5QrCode.stop();
            }
            // Redirect to summary
            setTimeout(() => {
                window.location.href = result.redirectUrl;
            }, 1000);
        } else {
            showToast(result.error, 'error');
            btnConfirm.disabled = false;
            btnConfirm.innerHTML = '<i class="fas fa-check"></i> Clôturer la ronde';
        }
    } catch (error) {
        console.error('Erreur:', error);
        showToast('Erreur lors de la finalisation', 'error');
        btnConfirm.disabled = false;
        btnConfirm.innerHTML = '<i class="fas fa-check"></i> Clôturer la ronde';
    }
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;

    const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle';
    toast.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;

    container.appendChild(toast);

    // Animate in
    setTimeout(() => toast.classList.add('show'), 10);

    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (html5QrCode) {
        html5QrCode.stop();
    }
    stopPhotoStream();
});
