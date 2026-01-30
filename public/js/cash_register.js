/**
 * SYSTÈME DE CAISSE - JavaScript
 * Gestion de l'interactivité de la caisse quotidienne
 */

// État global
let cashValidationData = null;
let currentEntryId = null;

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
	initQuickButtons();
	initManualEntry();
	initCashCounting();
	initModals();
	initCancelButtons();
	initCashInitialization();
	initCashClosure();
	initCardExchange();
	checkCurrentInitialization();
	autoRefreshTotals();
});

/**
 * Boutons de saisie rapide
 */
function initQuickButtons() {
	const quickButtons = document.querySelectorAll('.quick-btn');

	quickButtons.forEach(btn => {
		btn.addEventListener('click', function() {
			const amount = parseFloat(this.dataset.amount);
			const label = this.dataset.label;

			// Animation du bouton
			this.style.transform = 'scale(0.95)';
			setTimeout(() => {
				this.style.transform = '';
			}, 150);

			// Ouvre directement la modal de validation espèces
			// L'écriture sera créée seulement après validation
			showCashValidationModal(amount, {
				label: label,
				amount: amount,
				type: 'recette',
				paymentMethod: 'especes'
			});
		});
	});
}

/**
 * Saisie manuelle - Nouvelle version avec modal
 */
function initManualEntry() {
	const btnOpenManual = document.getElementById('btn-open-manual-entry');
	const btnConfirmManual = document.getElementById('btn-confirm-manual-entry');
	const manualTypeSelect = document.getElementById('manual-entry-type');
	const manualPaymentSelect = document.getElementById('manual-entry-payment');
	const manualAmountInput = document.getElementById('manual-entry-amount');
	const manualCashSection = document.getElementById('manual-cash-section');
	const manualCashTitle = document.getElementById('manual-cash-title');

	// Ouvre la modal
	if (btnOpenManual) {
		btnOpenManual.addEventListener('click', function() {
			resetManualModal();
			document.getElementById('modal-manual-entry').classList.add('active');
		});
	}

	// Affiche/masque la section espèces selon le mode de paiement et le type
	if (manualPaymentSelect && manualTypeSelect) {
		const toggleCashSection = function() {
			const isEspeces = manualPaymentSelect.value === 'especes';
			const type = manualTypeSelect.value;

			if (isEspeces) {
				manualCashSection.style.display = 'block';
				// Change le titre selon le type
				if (type === 'recette') {
					manualCashTitle.textContent = 'Espèces reçues';
				} else {
					manualCashTitle.textContent = 'Espèces sorties';
				}
			} else {
				manualCashSection.style.display = 'none';
			}
		};

		manualPaymentSelect.addEventListener('change', toggleCashSection);
		manualTypeSelect.addEventListener('change', toggleCashSection);
	}

	// Suggestion automatique des pièces/billets quand on change le montant
	if (manualAmountInput) {
		manualAmountInput.addEventListener('input', debounce(function() {
			const amount = parseFloat(manualAmountInput.value) || 0;
			if (amount > 0 && manualPaymentSelect.value === 'especes') {
				suggestManualCashBreakdown(amount);
			}
		}, 500));
	}

	// Calcule le total quand on modifie les pièces/billets
	const cashInputs = document.querySelectorAll('#manual-cash-section .cash-validation-input');
	cashInputs.forEach(input => {
		input.addEventListener('input', updateManualCashTotal);
	});

	// Confirme la saisie manuelle
	if (btnConfirmManual) {
		btnConfirmManual.addEventListener('click', confirmManualEntry);
	}
}

/**
 * Ajoute une écriture comptable
 */
async function addEntry(data) {
	// Si c'est un paiement en espèces ET une recette, ouvre la modal SANS créer l'écriture
	if (data.paymentMethod === 'especes' && data.type === 'recette') {
		showCashValidationModal(data.amount, data);
		resetManualForm();
		return;
	}

	// Sinon, crée l'écriture normalement (carte, chèque, virement, ou dépense en espèces)
	try {
		const response = await fetch('/admin/caisse/add-entry', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify(data)
		});

		const result = await response.json();

		if (result.success) {
			showNotification('Écriture ajoutée avec succès', 'success');

			// Réinitialise le formulaire manuel
			resetManualForm();

			// Recharge la page pour afficher la nouvelle écriture
			setTimeout(() => {
				window.location.reload();
			}, 1000);

		} else {
			showNotification('Erreur: ' + result.error, 'error');
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de l\'ajout de l\'écriture', 'error');
	}
}

/**
 * Réinitialise le formulaire manuel
 */
function resetManualForm() {
	document.getElementById('entry-amount').value = '';
	document.getElementById('entry-label').value = '';
	document.getElementById('entry-category').value = '';
	document.getElementById('entry-notes').value = '';
}

/**
 * Affiche la modal de validation des espèces
 */
let currentPaymentAmount = 0;
let currentChangeBreakdown = {};
let currentReceivedBreakdown = {};
let currentEntryData = null; // Stocke les données de l'écriture en attente

function showCashValidationModal(amount, entryData) {
	currentPaymentAmount = amount;
	currentEntryData = entryData; // Stocke les données pour créer l'écriture après validation

	const modal = document.getElementById('modal-cash-validation');
	const amountDisplay = document.getElementById('cash-amount-display');
	const receivedInput = document.getElementById('cash-received-amount');
	const changeDisplay = document.getElementById('change-display');
	const btnConfirm = document.getElementById('btn-confirm-cash');

	amountDisplay.textContent = amount.toFixed(2) + '€';
	receivedInput.value = '';
	changeDisplay.style.display = 'none';
	btnConfirm.disabled = true;

	// Écoute les changements sur le montant reçu
	receivedInput.removeEventListener('input', calculateChange);
	receivedInput.addEventListener('input', calculateChange);

	modal.classList.add('active');

	// Focus sur l'input
	setTimeout(() => receivedInput.focus(), 100);
}

/**
 * Calcule la monnaie à rendre
 */
function calculateChange() {
	const receivedAmount = parseFloat(document.getElementById('cash-received-amount').value) || 0;
	const changeDisplay = document.getElementById('change-display');
	const changeAmountEl = document.getElementById('change-amount');
	const changeBillsList = document.getElementById('change-bills-list');
	const btnConfirm = document.getElementById('btn-confirm-cash');

	if (receivedAmount < currentPaymentAmount) {
		changeDisplay.style.display = 'none';
		btnConfirm.disabled = true;
		return;
	}

	const changeAmount = receivedAmount - currentPaymentAmount;
	changeAmountEl.textContent = changeAmount.toFixed(2) + '€';

	// Calcule la décomposition du montant reçu (théorique)
	currentReceivedBreakdown = calculateOptimalChange(receivedAmount);

	// Récupère les quantités disponibles actuellement dans la caisse
	const availableCash = getCurrentCashAvailable();

	// Calcule la décomposition de la monnaie à rendre en tenant compte du stock
	const result = calculateChangeWithAvailability(changeAmount, availableCash, currentReceivedBreakdown);
	currentChangeBreakdown = result.breakdown;

	// Affiche la décomposition
	const denominationLabels = {
		bills500: '500€',
		bills200: '200€',
		bills100: '100€',
		bills050: '50€',
		bills020: '20€',
		bills010: '10€',
		bills005: '5€',
		coins200: '2€',
		coins100: '1€',
		coins050: '0.50€',
		coins020: '0.20€',
		coins010: '0.10€',
		coins005: '0.05€',
		coins002: '0.02€',
		coins001: '0.01€'
	};

	let html = '';
	let hasChange = false;
	for (const [field, count] of Object.entries(currentChangeBreakdown)) {
		if (count > 0) {
			hasChange = true;
			html += `
				<div class="change-suggestion-item">
					<span class="denom-label">${denominationLabels[field]}</span>
					<span class="denom-count">× ${count}</span>
				</div>
			`;
		}
	}

	if (!result.possible) {
		changeBillsList.innerHTML = '<p style="color: #dc3545; text-align: center;"><i class="fas fa-exclamation-triangle"></i> Impossible de rendre la monnaie exacte avec le contenu actuel de la caisse</p>';
		btnConfirm.disabled = true;
	} else if (!hasChange) {
		changeBillsList.innerHTML = '<p style="color: var(--twv-light-gray); text-align: center;">Pas de monnaie à rendre</p>';
		btnConfirm.disabled = false;
	} else {
		changeBillsList.innerHTML = html;
		btnConfirm.disabled = false;
	}

	changeDisplay.style.display = 'block';
}

/**
 * Calcule la décomposition optimale de la monnaie
 */
function calculateOptimalChange(amount) {
	const denominations = [
		{ field: 'bills500', value: 500 },
		{ field: 'bills200', value: 200 },
		{ field: 'bills100', value: 100 },
		{ field: 'bills050', value: 50 },
		{ field: 'bills020', value: 20 },
		{ field: 'bills010', value: 10 },
		{ field: 'bills005', value: 5 },
		{ field: 'coins200', value: 2 },
		{ field: 'coins100', value: 1 },
		{ field: 'coins050', value: 0.50 },
		{ field: 'coins020', value: 0.20 },
		{ field: 'coins010', value: 0.10 },
		{ field: 'coins005', value: 0.05 },
		{ field: 'coins002', value: 0.02 },
		{ field: 'coins001', value: 0.01 }
	];

	const breakdown = {};
	let remaining = Math.round(amount * 100) / 100;

	for (const denom of denominations) {
		const count = Math.floor(remaining / denom.value);
		if (count > 0) {
			breakdown[denom.field] = count;
			remaining = Math.round((remaining - (count * denom.value)) * 100) / 100;
		}
	}

	return breakdown;
}

/**
 * Validation et ajout des espèces dans la caisse
 */
async function validateCash() {
	if (!currentEntryData) {
		showNotification('Erreur: aucune écriture en attente', 'error');
		return;
	}

	// Calcule ce qui doit être ajouté/retiré de la caisse
	const cashUpdate = {};

	// Ajoute ce qui a été reçu
	for (const [field, count] of Object.entries(currentReceivedBreakdown)) {
		cashUpdate[field] = (cashUpdate[field] || 0) + count;
	}

	// Retire ce qui a été rendu en monnaie
	for (const [field, count] of Object.entries(currentChangeBreakdown)) {
		cashUpdate[field] = (cashUpdate[field] || 0) - count;
	}

	try {
		// ÉTAPE 1: Crée l'écriture comptable
		const entryResponse = await fetch('/admin/caisse/add-entry', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify(currentEntryData)
		});

		const entryResult = await entryResponse.json();

		if (!entryResult.success) {
			showNotification('Erreur lors de la création de l\'écriture: ' + entryResult.error, 'error');
			return;
		}

		// ÉTAPE 2: Met à jour la caisse physique
		const cashResponse = await fetch('/admin/caisse/validate-cash', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify(cashUpdate)
		});

		const cashResult = await cashResponse.json();

		if (cashResult.success) {
			showNotification('Transaction enregistrée avec succès', 'success');
			closeModal('modal-cash-validation');

			// Réinitialise les données
			currentEntryData = null;
			currentReceivedBreakdown = {};
			currentChangeBreakdown = {};

			// Recharge la page
			setTimeout(() => {
				window.location.reload();
			}, 1000);
		} else {
			showNotification('Attention: Écriture créée mais erreur lors de la mise à jour de la caisse', 'error');
			// Recharge quand même la page pour voir l'écriture
			setTimeout(() => {
				window.location.reload();
			}, 2000);
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de la validation', 'error');
	}
}

/**
 * Comptage de la caisse
 */
function initCashCounting() {
	const cashInputs = document.querySelectorAll('.cash-input:not(.cash-validation-input)');
	const btnSave = document.getElementById('btn-save-counting');

	// Auto-calcul lors de la saisie
	cashInputs.forEach(input => {
		input.addEventListener('input', debounce(function() {
			calculateCashTotal();
		}, 500));
	});

	// Sauvegarde
	if (btnSave) {
		btnSave.addEventListener('click', saveCashCounting);
	}
}

/**
 * Calcule le total de la caisse (côté client pour preview)
 */
function calculateCashTotal() {
	const denominations = {
		coins001: 0.01,
		coins002: 0.02,
		coins005: 0.05,
		coins010: 0.10,
		coins020: 0.20,
		coins050: 0.50,
		coins100: 1.00,
		coins200: 2.00,
		bills005: 5,
		bills010: 10,
		bills020: 20,
		bills050: 50,
		bills100: 100,
		bills200: 200,
		bills500: 500
	};

	let total = 0;

	for (const [field, value] of Object.entries(denominations)) {
		const input = document.querySelector(`[data-field="${field}"]`);
		if (input && !input.classList.contains('cash-validation-input')) {
			const count = parseInt(input.value) || 0;
			total += count * value;
		}
	}

	return total;
}

/**
 * Sauvegarde le comptage de la caisse
 */
async function saveCashCounting() {
	const cashInputs = document.querySelectorAll('.cash-input:not(.cash-validation-input)');
	const data = {};

	cashInputs.forEach(input => {
		const field = input.dataset.field;
		data[field] = parseInt(input.value) || 0;
	});

	try {
		const response = await fetch('/admin/caisse/update-counting', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify(data)
		});

		const result = await response.json();

		if (result.success) {
			showNotification('Comptage enregistré avec succès', 'success');

			// Met à jour l'affichage des résultats
			updateResultDisplay(result);
		} else {
			showNotification('Erreur lors de l\'enregistrement', 'error');
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de l\'enregistrement', 'error');
	}
}

/**
 * Met à jour l'affichage des résultats
 */
function updateResultDisplay(data) {
	document.getElementById('result-cash').textContent = parseFloat(data.totalCash).toFixed(2) + '€';
	document.getElementById('result-book').textContent = parseFloat(data.totalBook).toFixed(2) + '€';
	document.getElementById('result-difference').textContent = parseFloat(data.difference).toFixed(2) + '€';

	const diffElement = document.getElementById('result-difference');
	const statusElement = document.getElementById('result-status');
	const resultCard = document.querySelector('.result-card');

	const diff = parseFloat(data.difference);
	if (data.isBalanced) {
		diffElement.className = 'positive';
		statusElement.innerHTML = '<i class="fas fa-check-circle"></i> Caisse équilibrée';
		resultCard.classList.remove('not-balanced');
		resultCard.classList.add('balanced');
	} else if (diff > 0) {
		diffElement.className = 'positive';
		statusElement.innerHTML = '<i class="fas fa-check-circle"></i> Excédent de ' + diff.toFixed(2) + '€';
		resultCard.classList.remove('not-balanced');
		resultCard.classList.add('balanced');
	} else {
		diffElement.className = 'negative';
		statusElement.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Écart négatif constaté';
		resultCard.classList.remove('balanced');
		resultCard.classList.add('not-balanced');
	}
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

	// Bouton confirmation validation espèces
	const btnConfirmCash = document.getElementById('btn-confirm-cash');
	if (btnConfirmCash) {
		btnConfirmCash.addEventListener('click', validateCash);
	}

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
 * Boutons d'annulation d'écriture
 */
function initCancelButtons() {
	const cancelButtons = document.querySelectorAll('.btn-cancel-entry');

	cancelButtons.forEach(btn => {
		btn.addEventListener('click', function(e) {
			e.stopPropagation();

			currentEntryId = this.dataset.entryId;
			const label = this.closest('.entry-card').querySelector('.entry-label').textContent;

			document.getElementById('cancel-entry-label').textContent = label;
			document.getElementById('cancel-reason').value = '';

			document.getElementById('modal-cancel-entry').classList.add('active');
		});
	});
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
 * Rafraîchissement automatique des totaux
 */
function autoRefreshTotals() {
	setInterval(async () => {
		try {
			const response = await fetch('/admin/caisse/api/today-totals');
			const data = await response.json();

			// Met à jour les totaux
			document.getElementById('total-recettes').textContent = '+' + parseFloat(data.recettes).toFixed(2) + '€';
			document.getElementById('total-depenses').textContent = '-' + parseFloat(data.depenses).toFixed(2) + '€';
			document.getElementById('total-balance').textContent = parseFloat(data.balance).toFixed(2) + '€';

		} catch (error) {
			console.error('Erreur refresh:', error);
		}
	}, 30000); // Toutes les 30 secondes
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

/**
 * Debounce helper
 */
function debounce(func, wait) {
	let timeout;
	return function executedFunction(...args) {
		const later = () => {
			clearTimeout(timeout);
			func(...args);
		};
		clearTimeout(timeout);
		timeout = setTimeout(later, wait);
	};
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

/**
 * Initialisation de la caisse
 */
function initCashInitialization() {
	const btnInit = document.getElementById('btn-init-cash');
	const btnConfirmInit = document.getElementById('btn-confirm-init');

	if (btnInit) {
		btnInit.addEventListener('click', function() {
			document.getElementById('modal-init-cash').classList.add('active');
		});
	}

	if (btnConfirmInit) {
		btnConfirmInit.addEventListener('click', confirmCashInitialization);
	}

	// Écoute les changements dans les inputs de comptage de l'initialisation
	const initCashInputs = document.querySelectorAll('.init-cash-input');
	initCashInputs.forEach(input => {
		input.addEventListener('input', debounce(updateInitializationTotal, 300));
	});
}

/**
 * Met à jour le total du comptage d'initialisation
 */
function updateInitializationTotal() {
	const denominations = {
		bills500: 500,
		bills200: 200,
		bills100: 100,
		bills050: 50,
		bills020: 20,
		bills010: 10,
		bills005: 5,
		coins200: 2,
		coins100: 1,
		coins050: 0.50,
		coins020: 0.20,
		coins010: 0.10,
		coins005: 0.05,
		coins002: 0.02,
		coins001: 0.01
	};

	let total = 0;

	document.querySelectorAll('.init-cash-input').forEach(input => {
		const field = input.dataset.field;
		const count = parseInt(input.value) || 0;
		const value = denominations[field];

		if (value && count > 0) {
			total += count * value;
		}
	});

	const totalDisplay = document.getElementById('init-total-cash');
	if (totalDisplay) {
		totalDisplay.textContent = total.toFixed(2) + ' €';
	}
}

/**
 * Confirme l'initialisation de la caisse
 */
async function confirmCashInitialization() {
	const bookAmount = parseFloat(document.getElementById('init-book-amount').value);
	const notes = document.getElementById('init-notes').value.trim();
	const initDate = document.getElementById('init-date').value;

	if (!bookAmount || bookAmount < 0) {
		alert('Veuillez saisir un montant de cahier valide');
		return;
	}

	// Collecte tous les comptages
	const countingData = {};
	document.querySelectorAll('.init-cash-input').forEach(input => {
		const field = input.dataset.field;
		const value = parseInt(input.value) || 0;
		countingData[field] = value;
	});

	try {
		const response = await fetch('/admin/caisse/initialize', {
			method: 'POST',
			headers: {'Content-Type': 'application/json'},
			body: JSON.stringify({
				initDate: initDate,
				bookAmount: bookAmount,
				notes: notes || null,
				...countingData
			})
		});

		const result = await response.json();

		if (result.success) {
			showNotification('Caisse initialisée avec succès !', 'success');
			closeModal('modal-init-cash');

			// Recharge la page pour afficher les nouvelles valeurs
			setTimeout(() => {
				window.location.reload();
			}, 1000);
		} else {
			showNotification('Erreur: ' + result.error, 'error');
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de l\'initialisation', 'error');
	}
}

/**
 * Vérifie et affiche l'initialisation actuelle
 */
let currentInitializationId = null;

async function checkCurrentInitialization() {
	try {
		const response = await fetch('/admin/caisse/api/current-initialization');
		const data = await response.json();

		const initInfo = document.getElementById('init-info');
		const initDetails = document.getElementById('init-details');
		const btnInit = document.getElementById('btn-init-cash');
		const btnDeleteInit = document.getElementById('btn-delete-init');

		if (data.exists) {
			currentInitializationId = data.id;
			initDetails.textContent = `Espèces: ${data.totalCash.toFixed(2)}€ | Cahier: ${data.bookAmount.toFixed(2)}€ | Date: ${data.date} | Par: ${data.createdBy}`;
			initInfo.style.display = 'block';

			if (btnInit) {
				btnInit.style.display = 'none';
			}

			// Configure le bouton de suppression
			if (btnDeleteInit) {
				btnDeleteInit.addEventListener('click', deleteInitialization);
			}
		} else {
			currentInitializationId = null;
			initInfo.style.display = 'none';
			if (btnInit) {
				btnInit.style.display = 'inline-flex';
			}
		}

	} catch (error) {
		console.error('Erreur lors de la récupération de l\'initialisation:', error);
	}
}

/**
 * Supprime l'initialisation de la caisse
 */
async function deleteInitialization() {
	if (!currentInitializationId) {
		showNotification('Aucune initialisation à supprimer', 'error');
		return;
	}

	// Demande de confirmation
	if (!confirm('Êtes-vous sûr de vouloir supprimer l\'initialisation de la caisse ?\n\nCette action est irréversible et affectera tous les calculs du cahier comptable.')) {
		return;
	}

	const btn = document.getElementById('btn-delete-init');
	if (btn) {
		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
	}

	try {
		const response = await fetch(`/admin/caisse/initialize/${currentInitializationId}/delete`, {
			method: 'DELETE',
			headers: {'Content-Type': 'application/json'}
		});

		const result = await response.json();

		if (result.success) {
			showNotification('Initialisation supprimée avec succès', 'success');

			// Recharge la page
			setTimeout(() => {
				window.location.reload();
			}, 1000);
		} else {
			showNotification('Erreur: ' + result.error, 'error');
			if (btn) {
				btn.disabled = false;
				btn.innerHTML = '<i class="fas fa-trash"></i> Supprimer';
			}
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de la suppression', 'error');
		if (btn) {
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-trash"></i> Supprimer';
		}
	}
}

/**
 * Récupère les quantités disponibles actuellement dans la caisse
 */
function getCurrentCashAvailable() {
	const available = {};
	const cashInputs = document.querySelectorAll('.cash-input');

	cashInputs.forEach(input => {
		const field = input.dataset.field;
		const quantity = parseInt(input.value) || 0;
		available[field] = quantity;
	});

	return available;
}

/**
 * Calcule la monnaie à rendre en tenant compte des quantités disponibles
 * Utilise un algorithme glouton qui prend d'abord ce qui va être ajouté, puis ce qui est déjà en caisse
 */
function calculateChangeWithAvailability(changeAmount, available, receivedBreakdown) {
	const denominations = [
		{ field: 'bills500', value: 500 },
		{ field: 'bills200', value: 200 },
		{ field: 'bills100', value: 100 },
		{ field: 'bills050', value: 50 },
		{ field: 'bills020', value: 20 },
		{ field: 'bills010', value: 10 },
		{ field: 'bills005', value: 5 },
		{ field: 'coins200', value: 2 },
		{ field: 'coins100', value: 1 },
		{ field: 'coins050', value: 0.50 },
		{ field: 'coins020', value: 0.20 },
		{ field: 'coins010', value: 0.10 },
		{ field: 'coins005', value: 0.05 },
		{ field: 'coins002', value: 0.02 },
		{ field: 'coins001', value: 0.01 }
	];

	const breakdown = {};
	let remainingCents = Math.round(changeAmount * 100); // Convertit en centimes

	// Pour chaque dénomination, essaie d'utiliser ce qui sera disponible
	for (const denom of denominations) {
		if (remainingCents <= 0) break;

		const denominationCents = Math.round(denom.value * 100);

		// Quantité disponible = ce qui est déjà en caisse + ce qui sera ajouté
		const currentlyInRegister = available[denom.field] || 0;
		const comingIn = receivedBreakdown[denom.field] || 0;
		const totalAvailable = currentlyInRegister + comingIn;

		// Calcule combien on peut utiliser de cette dénomination
		const maxUsable = Math.floor(remainingCents / denominationCents);
		const countToUse = Math.min(maxUsable, totalAvailable);

		if (countToUse > 0) {
			breakdown[denom.field] = countToUse;
			remainingCents -= countToUse * denominationCents;
		}
	}

	// Vérifie si on a pu rendre toute la monnaie
	const possible = remainingCents === 0;

	return {
		breakdown: breakdown,
		possible: possible,
		remaining: remainingCents / 100 // Convertit en euros
	};
}

/**
 * Réinitialise la modal de saisie manuelle
 */
function resetManualModal() {
	document.getElementById('manual-entry-type').value = 'recette';
	document.getElementById('manual-entry-payment').value = 'especes';
	document.getElementById('manual-entry-amount').value = '';
	document.getElementById('manual-entry-label').value = '';
	document.getElementById('manual-entry-category').value = '';
	document.getElementById('manual-entry-notes').value = '';

	// Réinitialise les pièces/billets
	document.querySelectorAll('#manual-cash-section .cash-validation-input').forEach(input => {
		input.value = 0;
	});

	document.getElementById('manual-cash-section').style.display = 'block';
	document.getElementById('manual-cash-total').textContent = '0.00€';
}

/**
 * Suggère les pièces/billets pour le montant saisi
 */
function suggestManualCashBreakdown(amount) {
	const breakdown = calculateOptimalChange(amount);

	// Applique la suggestion aux inputs
	document.querySelectorAll('#manual-cash-section .cash-validation-input').forEach(input => {
		const field = input.dataset.field;
		input.value = breakdown[field] || 0;
	});

	updateManualCashTotal();
}

/**
 * Met à jour le total calculé des espèces
 */
function updateManualCashTotal() {
	const denominations = {
		bills500: 500,
		bills200: 200,
		bills100: 100,
		bills050: 50,
		bills020: 20,
		bills010: 10,
		bills005: 5,
		coins200: 2,
		coins100: 1,
		coins050: 0.50,
		coins020: 0.20,
		coins010: 0.10,
		coins005: 0.05,
		coins002: 0.02,
		coins001: 0.01
	};

	let total = 0;

	document.querySelectorAll('#manual-cash-section .cash-validation-input').forEach(input => {
		const field = input.dataset.field;
		const count = parseInt(input.value) || 0;
		const value = denominations[field];

		if (value && count > 0) {
			total += count * value;
		}
	});

	document.getElementById('manual-cash-total').textContent = total.toFixed(2) + '€';
}

/**
 * Confirme la saisie manuelle
 */
async function confirmManualEntry() {
	const btn = document.getElementById('btn-confirm-manual-entry');

	// Prevent double-click
	if (btn.disabled) {
		return;
	}

	const type = document.getElementById('manual-entry-type').value;
	const payment = document.getElementById('manual-entry-payment').value;
	const amount = parseFloat(document.getElementById('manual-entry-amount').value);
	const label = document.getElementById('manual-entry-label').value.trim();
	const category = document.getElementById('manual-entry-category').value.trim();
	const notes = document.getElementById('manual-entry-notes').value.trim();

	// Validation
	if (!label) {
		showNotification('Veuillez saisir un libellé', 'error');
		return;
	}

	if (!amount || amount <= 0) {
		showNotification('Veuillez saisir un montant valide', 'error');
		return;
	}

	// Disable button and show loading state
	btn.disabled = true;
	const originalText = btn.innerHTML;
	btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';

	// Si c'est un paiement en espèces
	if (payment === 'especes') {
		// Récupère le détail des pièces/billets
		const cashBreakdown = {};
		document.querySelectorAll('#manual-cash-section .cash-validation-input').forEach(input => {
			const field = input.dataset.field;
			const count = parseInt(input.value) || 0;
			if (count > 0) {
				cashBreakdown[field] = count;
			}
		});

		try {
			// ÉTAPE 1: Crée l'écriture comptable
			const entryResponse = await fetch('/admin/caisse/add-entry', {
				method: 'POST',
				headers: {'Content-Type': 'application/json'},
				body: JSON.stringify({
					label: label,
					amount: amount,
					type: type,
					paymentMethod: payment,
					category: category || null,
					notes: notes || null
				})
			});

			const entryResult = await entryResponse.json();

			if (!entryResult.success) {
				showNotification('Erreur lors de la création de l\'écriture: ' + entryResult.error, 'error');
				btn.disabled = false;
				btn.innerHTML = originalText;
				return;
			}

			// ÉTAPE 2: Met à jour la caisse physique pour les recettes, ou déduit pour les dépenses
			const cashUpdate = {};

			if (type === 'recette') {
				// Pour les recettes, on ajoute les espèces reçues
				for (const [field, count] of Object.entries(cashBreakdown)) {
					cashUpdate[field] = count;
				}
			} else {
				// Pour les dépenses, on retire les espèces
				for (const [field, count] of Object.entries(cashBreakdown)) {
					cashUpdate[field] = -count;
				}
			}

			const cashResponse = await fetch('/admin/caisse/validate-cash', {
				method: 'POST',
				headers: {'Content-Type': 'application/json'},
				body: JSON.stringify(cashUpdate)
			});

			const cashResult = await cashResponse.json();

			if (cashResult.success) {
				showNotification('Transaction enregistrée avec succès', 'success');
				closeModal('modal-manual-entry');
				setTimeout(() => {
					window.location.reload();
				}, 1000);
			} else {
				showNotification('Attention: Écriture créée mais erreur lors de la mise à jour de la caisse', 'error');
				setTimeout(() => {
					window.location.reload();
				}, 2000);
			}

		} catch (error) {
			console.error('Erreur:', error);
			showNotification('Erreur lors de l\'enregistrement', 'error');
			btn.disabled = false;
			btn.innerHTML = originalText;
		}

	} else {
		// Pour les autres modes de paiement (carte, chèque, etc.), juste créer l'écriture
		try {
			const response = await fetch('/admin/caisse/add-entry', {
				method: 'POST',
				headers: {'Content-Type': 'application/json'},
				body: JSON.stringify({
					label: label,
					amount: amount,
					type: type,
					paymentMethod: payment,
					category: category || null,
					notes: notes || null
				})
			});

			const result = await response.json();

			if (result.success) {
				showNotification('Écriture ajoutée avec succès', 'success');
				closeModal('modal-manual-entry');
				setTimeout(() => {
					window.location.reload();
				}, 1000);
			} else {
				showNotification('Erreur: ' + result.error, 'error');
				btn.disabled = false;
				btn.innerHTML = originalText;
			}

		} catch (error) {
			console.error('Erreur:', error);
			showNotification('Erreur lors de l\'ajout de l\'écriture', 'error');
			btn.disabled = false;
			btn.innerHTML = originalText;
		}
	}
}

// ========================================
// CLÔTURE DE CAISSE
// ========================================

/**
 * Initialise la clôture de caisse
 */
function initCashClosure() {
	const btnCloseCash = document.getElementById('btn-close-cash');
	const btnConfirmClosure = document.getElementById('btn-confirm-closure');

	if (btnCloseCash) {
		btnCloseCash.addEventListener('click', function() {
			document.getElementById('modal-close-cash').classList.add('active');
		});
	}

	if (btnConfirmClosure) {
		btnConfirmClosure.addEventListener('click', confirmClosure);
	}
}

/**
 * Confirme la clôture de caisse
 */
async function confirmClosure() {
	const notes = document.getElementById('closure-notes').value.trim();
	const btn = document.getElementById('btn-confirm-closure');

	// Disable button to prevent double-click
	btn.disabled = true;
	btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Création en cours...';

	try {
		const response = await fetch('/admin/caisse/close', {
			method: 'POST',
			headers: {'Content-Type': 'application/json'},
			body: JSON.stringify({
				notes: notes || null
			})
		});

		const result = await response.json();

		if (result.success) {
			showNotification('Clôture créée avec succès. PDF généré.', 'success');
			closeModal('modal-close-cash');

			// Propose de télécharger le PDF
			setTimeout(() => {
				if (confirm('Voulez-vous télécharger le PDF de clôture ?')) {
					window.location.href = '/admin/caisse/closure/' + result.closureId + '/pdf';
				}
				window.location.reload();
			}, 1000);
		} else {
			showNotification('Erreur: ' + (result.error || 'Erreur inconnue'), 'error');
			console.error('Erreur clôture:', result);
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-file-pdf"></i> Créer la clôture';
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de la création de la clôture: ' + error.message, 'error');
		btn.disabled = false;
		btn.innerHTML = '<i class="fas fa-file-pdf"></i> Créer la clôture';
	}
}

// ========================================
// ÉCHANGE CARTE (Card Exchange)
// ========================================

/**
 * Initialise l'échange carte
 */
function initCardExchange() {
	const btnCardExchange = document.getElementById('btn-card-exchange');
	const btnConfirmExchange = document.getElementById('btn-confirm-card-exchange');
	const amountInput = document.getElementById('card-exchange-amount');
	const exchangeInputs = document.querySelectorAll('.exchange-cash-input');

	if (btnCardExchange) {
		btnCardExchange.addEventListener('click', function() {
			resetCardExchangeModal();
			document.getElementById('modal-card-exchange').classList.add('active');
		});
	}

	if (amountInput) {
		amountInput.addEventListener('input', function() {
			const amount = parseFloat(amountInput.value) || 0;
			document.getElementById('exchange-requested-amount').textContent = amount.toFixed(2) + '€';
			validateCardExchange();
		});
	}

	// Calcule le total quand on modifie les inputs
	exchangeInputs.forEach(input => {
		input.addEventListener('input', function() {
			validateInputAgainstAvailable(this);
			updateExchangeCashTotal();
			validateCardExchange();
		});
	});

	if (btnConfirmExchange) {
		btnConfirmExchange.addEventListener('click', confirmCardExchange);
	}
}

/**
 * Réinitialise la modal d'échange carte
 */
function resetCardExchangeModal() {
	const amountInput = document.getElementById('card-exchange-amount');
	if (amountInput) {
		amountInput.value = '';
	}

	document.querySelectorAll('.exchange-cash-input').forEach(input => {
		input.value = 0;
	});

	document.getElementById('exchange-requested-amount').textContent = '0.00€';
	document.getElementById('exchange-cash-total').textContent = '0.00€';
	document.getElementById('exchange-cash-total').style.color = 'var(--twv-yellow)';
	document.getElementById('exchange-difference-row').style.display = 'none';
	document.getElementById('exchange-error-message').style.display = 'none';
	document.getElementById('btn-confirm-card-exchange').disabled = true;
}

/**
 * Valide que l'input ne dépasse pas la quantité disponible
 */
function validateInputAgainstAvailable(input) {
	const field = input.dataset.field;
	const availableSpan = document.getElementById('avail-' + field);

	if (availableSpan) {
		const availableMatch = availableSpan.textContent.match(/\((\d+)\)/);
		const available = availableMatch ? parseInt(availableMatch[1]) : 0;
		const requested = parseInt(input.value) || 0;

		if (requested > available) {
			input.value = available;
		}
	}
}

/**
 * Met à jour le total des espèces sélectionnées pour l'échange
 */
function updateExchangeCashTotal() {
	const denominations = {
		bills500: 500,
		bills200: 200,
		bills100: 100,
		bills050: 50,
		bills020: 20,
		bills010: 10,
		bills005: 5,
		coins200: 2,
		coins100: 1,
		coins050: 0.50,
		coins020: 0.20,
		coins010: 0.10,
		coins005: 0.05,
		coins002: 0.02,
		coins001: 0.01
	};

	let total = 0;

	document.querySelectorAll('.exchange-cash-input').forEach(input => {
		const field = input.dataset.field;
		const count = parseInt(input.value) || 0;
		const value = denominations[field];

		if (value && count > 0) {
			total += count * value;
		}
	});

	const totalEl = document.getElementById('exchange-cash-total');
	totalEl.textContent = total.toFixed(2) + '€';

	return total;
}

/**
 * Valide l'échange carte
 */
function validateCardExchange() {
	const requestedAmount = parseFloat(document.getElementById('card-exchange-amount').value) || 0;
	const selectedTotal = updateExchangeCashTotal();
	const btnConfirm = document.getElementById('btn-confirm-card-exchange');
	const errorMessage = document.getElementById('exchange-error-message');
	const errorText = document.getElementById('exchange-error-text');
	const differenceRow = document.getElementById('exchange-difference-row');
	const differenceEl = document.getElementById('exchange-difference');
	const totalEl = document.getElementById('exchange-cash-total');

	// Réinitialise
	errorMessage.style.display = 'none';
	btnConfirm.disabled = true;

	if (requestedAmount <= 0) {
		return;
	}

	// Affiche la différence
	const diff = selectedTotal - requestedAmount;
	differenceRow.style.display = 'block';
	differenceEl.textContent = (diff >= 0 ? '+' : '') + diff.toFixed(2) + '€';

	if (diff === 0) {
		differenceEl.style.color = '#28a745';
		totalEl.style.color = '#28a745';
		btnConfirm.disabled = false;
	} else if (diff > 0) {
		differenceEl.style.color = '#17a2b8';
		totalEl.style.color = '#17a2b8';
		// Permet de donner plus si l'utilisateur le souhaite
		btnConfirm.disabled = false;
	} else {
		differenceEl.style.color = '#dc3545';
		totalEl.style.color = '#dc3545';
		errorMessage.style.display = 'block';
		errorText.textContent = 'Le montant sélectionné est inférieur au montant demandé';
	}

	// Vérifie qu'il y a assez en caisse pour chaque dénomination
	let hasError = false;
	document.querySelectorAll('.exchange-cash-input').forEach(input => {
		const field = input.dataset.field;
		const requested = parseInt(input.value) || 0;
		const availableSpan = document.getElementById('avail-' + field);

		if (availableSpan && requested > 0) {
			const availableMatch = availableSpan.textContent.match(/\((\d+)\)/);
			const available = availableMatch ? parseInt(availableMatch[1]) : 0;

			if (requested > available) {
				hasError = true;
				errorMessage.style.display = 'block';
				errorText.textContent = 'Quantité insuffisante en caisse pour certaines dénominations';
			}
		}
	});

	if (hasError) {
		btnConfirm.disabled = true;
	}
}

/**
 * Confirme l'échange carte
 */
async function confirmCardExchange() {
	const btn = document.getElementById('btn-confirm-card-exchange');

	// Prevent double-click
	if (btn.disabled) {
		return;
	}

	btn.disabled = true;
	const originalText = btn.innerHTML;
	btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';

	// Récupère le montant de l'échange
	const amount = parseFloat(document.getElementById('card-exchange-amount').value) || 0;

	if (amount <= 0) {
		showNotification('Veuillez saisir un montant valide', 'error');
		btn.disabled = false;
		btn.innerHTML = originalText;
		return;
	}

	// Collecte les espèces à retirer
	const exchangeData = { amount: amount };
	document.querySelectorAll('.exchange-cash-input').forEach(input => {
		const field = input.dataset.field;
		const count = parseInt(input.value) || 0;
		if (count > 0) {
			exchangeData[field] = count;
		}
	});

	// Vérifie qu'il y a des espèces sélectionnées
	const hasCoins = Object.keys(exchangeData).some(key => key !== 'amount');
	if (!hasCoins) {
		showNotification('Veuillez sélectionner des espèces à donner', 'error');
		btn.disabled = false;
		btn.innerHTML = originalText;
		return;
	}

	try {
		const response = await fetch('/admin/caisse/card-exchange', {
			method: 'POST',
			headers: {'Content-Type': 'application/json'},
			body: JSON.stringify(exchangeData)
		});

		const result = await response.json();

		if (result.success) {
			showNotification(result.message, 'success');
			closeModal('modal-card-exchange');

			// Met à jour l'affichage des compteurs disponibles
			if (result.counting) {
				updateAvailableCounts(result.counting);
			}

			// Met à jour les totaux
			updateResultDisplay({
				totalCash: result.totalCash,
				totalBook: result.totalBook,
				difference: result.difference,
				isBalanced: result.isBalanced
			});

			// Recharge la page après un court délai pour afficher la nouvelle écriture
			setTimeout(() => {
				window.location.reload();
			}, 1500);
		} else {
			showNotification('Erreur: ' + result.error, 'error');
			btn.disabled = false;
			btn.innerHTML = originalText;
		}

	} catch (error) {
		console.error('Erreur:', error);
		showNotification('Erreur lors de l\'échange', 'error');
		btn.disabled = false;
		btn.innerHTML = originalText;
	}
}

/**
 * Met à jour les compteurs de quantités disponibles
 */
function updateAvailableCounts(counting) {
	for (const [field, value] of Object.entries(counting)) {
		const span = document.getElementById('avail-' + field);
		if (span) {
			span.textContent = '(' + value + ')';
		}

		// Met aussi à jour les inputs de comptage de la caisse principale
		const mainInput = document.querySelector(`.cash-input[data-field="${field}"]:not(.exchange-cash-input)`);
		if (mainInput) {
			mainInput.value = value;
		}
	}
}
