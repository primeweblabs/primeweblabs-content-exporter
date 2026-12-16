(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// 1. Inject Export button on edit.php, upload.php, and edit-tags.php.
		if (typeof window.pwlExportData === 'object' && window.pwlExportData && window.pwlExportData.url) {
			var wrap = document.querySelector('#wpbody-content .wrap');
			if (wrap && !wrap.querySelector('.pwl-export-list-btn')) {
				var btn = document.createElement('a');
				btn.href = window.pwlExportData.url;
				btn.className = 'page-title-action pwl-export-list-btn';
				var icon = document.createElement('span');
				icon.className = 'dashicons dashicons-download';
				icon.setAttribute('aria-hidden', 'true');
				btn.appendChild(icon);
				btn.appendChild(document.createTextNode(window.pwlExportData.label || 'Export'));

				var addNew = wrap.querySelector('.page-title-action');
				var heading = wrap.querySelector('h1.wp-heading-inline');
				if (addNew && addNew.parentNode) {
					addNew.parentNode.insertBefore(btn, addNew.nextSibling);
				} else if (heading && heading.parentNode) {
					heading.parentNode.insertBefore(btn, heading.nextSibling);
				}
			}
		}

		// 2. Select All / Deselect All helpers on Tools -> PrimeWebLabs Content Exporter.
		document.querySelectorAll('.pwl-export-select-all, .pwl-export-deselect-all').forEach(function (button) {
			button.addEventListener('click', function () {
				var target = button.getAttribute('data-target');
				var grid = document.querySelector('.pwl-export-checkbox-grid[data-group="' + target + '"]');
				if (!grid) {
					return;
				}
				var check = button.classList.contains('pwl-export-select-all');
				grid.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
					checkbox.checked = check;
				});
			});
		});
	});
}());
