/**
 * CAHIER DE COMPTABILITÉ - JavaScript
 * Gestion de l'interactivité du cahier comptable
 */

let currentEntryId = null;

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
	initCancelButtons();
	initModals();
});

/**
 * Boutons d'annulation d'écriture
 */
function initCancelButtons() {
	const cancelButtons = document.querySelectorAll('.btn-cancel-entry-small');

	cancelButtons.forEach(btn => {
		btn.addEventListener('click', function(e) {
			e.stopPropagation();

			currentEntryId = this.dataset.entryId;
			const label = this.dataset.entryLabel;

			document.getElementById('cancel-entry-label').textContent = label;
			document.getElementById('cancel-reason').value = '';

			document.getElementById('modal-cancel-entry').classList.add('active');
		});
	});
}

/**
 * Gestion des modales
 */
function initModals() {
	// Fermeture
	const closeButtons = document.querySelectorAll('.modal-close');
	closeButtons.forEach(btn => {
		btn.addEventListener('click', function() {
			const modal = this.closest('.modal');
			closeModal(modal.id);
		});
	});

	// Fermeture en cliquant en dehors
	document.querySelectorAll('.modal').forEach(modal => {
		modal.addEventListener('click', function(e) {
			if (e.target === this) {
				closeModal(this.id);
			}
		});
	});

	// Bouton confirmation annulation
	const btnConfirmCancel = document.getElementById('btn-confirm-cancel');
	if (btnConfirmCancel) {
		btnConfirmCancel.addEventListener('click', confirmCancelEntry);
	}
}

/**
 * Ferme une modal
 */
function closeModal(modalId) {
	const modal = document.getElementById(modalId);
	if (modal) {
		modal.classList.remove('active');
	}
}

/**
 * Confirme l'annulation d'une écriture
 */
async function confirmCancelEntry() {
	const reason = document.getElementById('cancel-reason').value.trim();

	if (!reason) {
		alert('Veuillez indiquer une raison pour l\'annulation');
		return;
	}

	try {
		const response = await fetch(`/admin/caisse/cancel-entry/${currentEntryId}`, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify({ reason: reason })
		});

		const result = await response.json();

		if (result.success) {
			showNotification('Écriture annulée avec succès', 'success');
			closeModal('modal-cancel-entry');

			setTimeout(() => {
				window.location.reload();
			}, 1000);
		} else {
			showNotification('Erreur lors de l\'annulation', 'error');
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de l\'annulation', 'error');
	}
}

/**
 * Affiche une notification
 */
function showNotification(message, type = 'info') {
	// Crée un élément de notification
	const notification = document.createElement('div');
	notification.className = `notification notification-${type}`;
	notification.innerHTML = `
		<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i>
		<span>${message}</span>
	`;

	// Style inline
	Object.assign(notification.style, {
		position: 'fixed',
		top: '20px',
		right: '20px',
		background: type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8',
		color: 'white',
		padding: '1rem 1.5rem',
		borderRadius: '8px',
		boxShadow: '0 4px 12px rgba(0,0,0,0.3)',
		zIndex: '99999',
		display: 'flex',
		alignItems: 'center',
		gap: '0.75rem',
		animation: 'slideIn 0.3s ease'
	});

	document.body.appendChild(notification);

	// Supprime après 4 secondes
	setTimeout(() => {
		notification.style.animation = 'slideOut 0.3s ease';
		setTimeout(() => {
			notification.remove();
		}, 300);
	}, 4000);
}

// Animations CSS
const style = document.createElement('style');
style.textContent = `
	@keyframes slideIn {
		from {
			transform: translateX(400px);
			opacity: 0;
		}
		to {
			transform: translateX(0);
			opacity: 1;
		}
	}

	@keyframes slideOut {
		from {
			transform: translateX(0);
			opacity: 1;
		}
		to {
			transform: translateX(400px);
			opacity: 0;
		}
	}
`;
document.head.appendChild(style);
