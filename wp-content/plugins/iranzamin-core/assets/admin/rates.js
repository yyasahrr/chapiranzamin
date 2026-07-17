/**
 * هسته چاپ ایران‌زمین — ابزار فرم‌های نرخ در پیشخوان.
 * - تکرارشونده‌ها: افزودن/حذف ردیف (کلون ردیف آخر و پاک‌سازی مقادیر)
 * - تاگل نمایش وابسته به چک‌باکس (بخش override ویژگی‌ها)
 */
(function () {
	'use strict';

	function closest(el, selector) {
		while (el && el.nodeType === 1) {
			if (el.matches(selector)) {
				return el;
			}
			el = el.parentElement;
		}
		return null;
	}

	function clearRowInputs(row) {
		Array.prototype.forEach.call(row.querySelectorAll('input, select, textarea'), function (input) {
			if (input.type === 'checkbox' || input.type === 'radio') {
				input.checked = false;
			} else if (input.tagName === 'SELECT') {
				input.selectedIndex = 0;
			} else {
				input.value = '';
			}
		});
	}

	document.addEventListener('click', function (event) {
		var addBtn = closest(event.target, '[data-irz-add]');
		if (addBtn) {
			event.preventDefault();
			var repeater = closest(addBtn, '[data-irz-repeater]');
			if (!repeater) {
				return;
			}
			var rowsWrap = repeater.querySelector('[data-irz-rows]');
			if (!rowsWrap) {
				return;
			}
			var lastRow = rowsWrap.querySelector('tr:last-of-type');
			if (!lastRow) {
				return;
			}
			var clone = lastRow.cloneNode(true);
			clearRowInputs(clone);
			rowsWrap.appendChild(clone);
			return;
		}

		var removeBtn = closest(event.target, '[data-irz-remove]');
		if (removeBtn) {
			event.preventDefault();
			var row = closest(removeBtn, 'tr');
			var tbody = row ? row.parentElement : null;
			if (!row || !tbody) {
				return;
			}
			// ردیف آخر را حذف نکن تا قالب از دست نرود.
			if (tbody.querySelectorAll('tr').length > 1) {
				tbody.removeChild(row);
			} else {
				clearRowInputs(row);
			}
		}
	});

	function syncToggles() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-irz-toggle]'), function (checkbox) {
			var target = document.querySelector(checkbox.getAttribute('data-irz-toggle'));
			if (target) {
				target.style.display = checkbox.checked ? '' : 'none';
			}
		});
	}

	document.addEventListener('change', function (event) {
		if (event.target && event.target.matches('[data-irz-toggle]')) {
			syncToggles();
		}
	});

	document.addEventListener('DOMContentLoaded', syncToggles);
})();
