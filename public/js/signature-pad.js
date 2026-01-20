/**
 * Signature Pad Module
 * Simple signature capture using HTML5 Canvas
 */

function initSignaturePad(canvasId, hiddenInputId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        console.warn('Signature pad canvas not found:', canvasId);
        return null;
    }

    const ctx = canvas.getContext('2d');
    let isDrawing = false;
    let lastX = 0;
    let lastY = 0;
    let isEmpty = true;

    // Set canvas size
    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;

        canvas.width = rect.width * dpr;
        canvas.height = rect.height * dpr;

        ctx.scale(dpr, dpr);
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    }

    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    // Get position from event
    function getPosition(e) {
        const rect = canvas.getBoundingClientRect();

        if (e.touches && e.touches[0]) {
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

    // Start drawing
    function startDrawing(e) {
        isDrawing = true;
        const pos = getPosition(e);
        lastX = pos.x;
        lastY = pos.y;
        e.preventDefault();
    }

    // Draw line
    function draw(e) {
        if (!isDrawing) return;

        const pos = getPosition(e);

        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();

        lastX = pos.x;
        lastY = pos.y;
        isEmpty = false;

        e.preventDefault();
    }

    // Stop drawing
    function stopDrawing() {
        if (isDrawing) {
            isDrawing = false;
            saveSignature();
        }
    }

    // Save signature to hidden input
    function saveSignature() {
        if (!isEmpty) {
            const hiddenInput = document.getElementById(hiddenInputId);
            if (hiddenInput) {
                hiddenInput.value = canvas.toDataURL('image/png');
            }
        }
    }

    // Clear canvas
    function clear() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        isEmpty = true;
        const hiddenInput = document.getElementById(hiddenInputId);
        if (hiddenInput) {
            hiddenInput.value = '';
        }
    }

    // Convert to data URL
    function toDataURL() {
        return canvas.toDataURL('image/png');
    }

    // Check if empty
    function checkIsEmpty() {
        return isEmpty;
    }

    // Mouse events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);

    // Touch events
    canvas.addEventListener('touchstart', startDrawing, { passive: false });
    canvas.addEventListener('touchmove', draw, { passive: false });
    canvas.addEventListener('touchend', stopDrawing);

    return {
        clear: clear,
        toDataURL: toDataURL,
        isEmpty: checkIsEmpty
    };
}

// Export for use
if (typeof window !== 'undefined') {
    window.initSignaturePad = initSignaturePad;
}
