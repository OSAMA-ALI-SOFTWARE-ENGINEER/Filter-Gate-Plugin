/**
 * FilterGate - Frontend JavaScript
 *
 * Handles frontend interactions for the filter component
 *
 * @package FilterGate
 */

(function () {
	'use strict';

	// Category dropdown navigation to archive page
	document.addEventListener('DOMContentLoaded', function () {
		const categorySelects = document.querySelectorAll(
			'.filtergate-category-select'
		);

		categorySelects.forEach(function (select) {
			select.addEventListener('change', function () {
				if (this.value) {
					// Get the current search term if any
					const searchInput = document.querySelector(
						'.filtergate-search-input'
					);
					const searchTerm = searchInput ? searchInput.value : '';

					// Build the URL with search parameter if present
					let url = this.value;
					if (searchTerm) {
						const separator = url.indexOf('?') > -1 ? '&' : '?';
						url += separator + 's=' + encodeURIComponent(searchTerm);
					}

					// Navigate to the category archive page
					window.location.href = url;
				}
			});
		});

		// Form submission for search
		const forms = document.querySelectorAll(
			'.filtergate-form'
		);
		forms.forEach(function (form) {
			form.addEventListener('submit', function (e) {
				// Get category dropdown if present
				const categorySelect = form.querySelector(
					'.filtergate-category-select'
				);
				const searchInput = form.querySelector(
					'.filtergate-search-input'
				);

				if (categorySelect && categorySelect.value) {
					// If category is selected, navigate to category archive with search
					e.preventDefault();
					const searchTerm = searchInput ? searchInput.value : '';
					let url = categorySelect.value;

					if (searchTerm) {
						const separator = url.indexOf('?') > -1 ? '&' : '?';
						url += separator + 's=' + encodeURIComponent(searchTerm);
					}

					window.location.href = url;
				} else if (searchInput && searchInput.value) {
					// If just search (no category), redirect to WordPress search page
					e.preventDefault();
					const searchTerm = searchInput.value;
					window.location.href = '/?s=' + encodeURIComponent(searchTerm);
				}

				// Disable submit button to prevent double submission
				const button = form.querySelector(
					'.filtergate-search-button'
				);
				if (button) {
					button.disabled = true;
				}
			});
		});

		// Clear search input functionality
		const searchInputs = document.querySelectorAll(
			'.filtergate-search-input'
		);

		searchInputs.forEach(function (input) {
			// Handle clear button click
			const wrapper = input.closest('.filtergate-search-wrapper');
			if (!wrapper) return;

			// Find clear button
			let clearBtn = wrapper.querySelector('.filtergate-clear-search');

			input.addEventListener('input', function () {
				// Dynamically show/hide clear button
				if (!clearBtn) return;

				if (this.value.length > 0) {
					clearBtn.style.display = 'flex';
				} else {
					clearBtn.style.display = 'none';
				}
			});

			// Clear input on clear button click
			if (clearBtn) {
				clearBtn.addEventListener('click', function (e) {
					e.preventDefault();
					input.value = '';
					input.focus();
					this.style.display = 'none';
				});
			}
		});
	});
})();
