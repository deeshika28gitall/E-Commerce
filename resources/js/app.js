import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    const bindOrderCancelForms = (root = document) => {
        root.querySelectorAll('[data-order-cancel-form]').forEach((form) => {
            if (form.dataset.bound === '1') {
                return;
            }

            const reason = form.querySelector('[data-order-cancel-reason]');
            const otherWrap = form.querySelector('[data-order-cancel-other-wrap]');
            const other = form.querySelector('[data-order-cancel-other]');

            if (!reason || !otherWrap || !other) {
                return;
            }

            form.dataset.bound = '1';

            const sync = () => {
                const needsOther = reason.value === 'Other';
                otherWrap.classList.toggle('d-none', !needsOther);
                other.required = needsOther;

                if (!needsOther) {
                    other.value = '';
                }
            };

            reason.addEventListener('change', sync);
            sync();
        });
    };

    const syncPasswordToggleState = (button, input) => {
        const isVisible = input.type === 'text';
        button.setAttribute('aria-pressed', isVisible ? 'true' : 'false');
        button.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
        button.dataset.state = isVisible ? 'visible' : 'hidden';
    };

    const bindPasswordToggles = (root) => {
        if (!root) {
            return;
        }

        root.querySelectorAll('[data-password-toggle]').forEach((button) => {
            if (button.dataset.bound === '1') {
                return;
            }

            const targetSelector = button.dataset.passwordTarget;
            const input = targetSelector ? root.querySelector(targetSelector) : null;

            if (!input) {
                return;
            }

            button.dataset.bound = '1';
            syncPasswordToggleState(button, input);

            button.addEventListener('click', () => {
                input.type = input.type === 'password' ? 'text' : 'password';
                syncPasswordToggleState(button, input);
                input.focus({ preventScroll: true });
            });
        });
    };

    const bindCmsImagePreviews = (root = document) => {
        root.querySelectorAll('[data-cms-image-field]').forEach((field) => {
            if (field.dataset.bound === '1') {
                return;
            }

            const urlInput = field.querySelector('[data-cms-image-url]');
            const fileInput = field.querySelector('[data-cms-image-file]');
            const currentInput = field.querySelector('[data-cms-current-value]');
            const removeInput = field.querySelector('[data-cms-remove-flag]');
            const urlPreviewWrap = field.querySelector('[data-cms-url-preview-wrap]');
            const urlPreview = field.querySelector('[data-cms-url-preview]');
            const urlPreviewRemove = field.querySelector('[data-cms-url-preview-remove]');
            const uploadPreviewWrap = field.querySelector('[data-cms-upload-preview-wrap]');
            const uploadPreview = field.querySelector('[data-cms-upload-preview]');
            const uploadPreviewRemove = field.querySelector('[data-cms-upload-preview-remove]');

            if (!urlInput || !fileInput || !currentInput || !removeInput || !urlPreviewWrap || !urlPreview || !uploadPreviewWrap || !uploadPreview) {
                return;
            }

            field.dataset.bound = '1';

            const setPreviewState = (previewWrap, previewImage, src) => {
                if (!src) {
                    previewImage.removeAttribute('src');
                    previewWrap.hidden = true;
                    return;
                }

                previewImage.src = src;
                previewWrap.hidden = false;
            };

            const resolvedExternalPreview = (value) => {
                const clean = value.trim();

                if (!clean) {
                    return '';
                }

                if (clean.startsWith('http://') || clean.startsWith('https://') || clean.startsWith('data:image')) {
                    return clean;
                }

                if (clean.startsWith('/storage/')) {
                    return clean;
                }

                return `/storage/${clean.replace(/^\/+/, '')}`;
            };

            const markDirty = () => {
                removeInput.value = '0';
            };

            const syncUrlPreview = () => {
                const url = urlInput.value.trim();
                setPreviewState(urlPreviewWrap, urlPreview, resolvedExternalPreview(url));
            };

            const syncUploadPreviewFromFile = () => {
                const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;

                if (!file) {
                    const savedValue = currentInput.value.trim();

                    if (!savedValue) {
                        setPreviewState(uploadPreviewWrap, uploadPreview, '');
                        return;
                    }

                    const savedSrc = resolvedExternalPreview(savedValue);
                    const isExternal = savedValue.startsWith('http://') || savedValue.startsWith('https://') || savedValue.startsWith('data:image');
                    setPreviewState(uploadPreviewWrap, uploadPreview, isExternal ? '' : savedSrc);
                    return;
                }

                const reader = new FileReader();

                reader.onload = () => {
                    setPreviewState(uploadPreviewWrap, uploadPreview, typeof reader.result === 'string' ? reader.result : '');
                };

                reader.onerror = () => {
                    setPreviewState(uploadPreviewWrap, uploadPreview, '');
                };

                reader.readAsDataURL(file);
            };

            const clearUrlSource = () => {
                urlInput.value = '';
                currentInput.value = '';
                removeInput.value = '1';
                syncUrlPreview();
            };

            const clearUploadSource = () => {
                fileInput.value = '';
                currentInput.value = '';
                removeInput.value = '1';
                syncUploadPreviewFromFile();
            };

            urlInput.addEventListener('input', () => {
                markDirty();
                syncUrlPreview();
            });

            urlInput.addEventListener('change', () => {
                markDirty();
                syncUrlPreview();
            });

            fileInput.addEventListener('change', () => {
                markDirty();
                syncUploadPreviewFromFile();
            });

            if (urlPreviewRemove) {
                urlPreviewRemove.addEventListener('click', clearUrlSource);
            }

            if (uploadPreviewRemove) {
                uploadPreviewRemove.addEventListener('click', clearUploadSource);
            }

            syncUrlPreview();
            syncUploadPreviewFromFile();
        });
    };

    const bindCouponOfferImagePreview = (root = document) => {
        root.querySelectorAll('[data-coupon-offer-image-field]').forEach((field) => {
            if (field.dataset.bound === '1') {
                return;
            }

            const fileInput = field.querySelector('[data-coupon-offer-file]');
            const currentInput = field.querySelector('[data-coupon-offer-current-value]');
            const removeInput = field.querySelector('[data-coupon-offer-remove-flag]');
            const previewWrap = field.querySelector('[data-coupon-offer-preview-wrap]');
            const previewImage = field.querySelector('[data-coupon-offer-preview]');
            const previewRemove = field.querySelector('[data-coupon-offer-preview-remove]');

            if (!fileInput || !currentInput || !removeInput || !previewWrap || !previewImage) {
                return;
            }

            field.dataset.bound = '1';

            const resolvePublicImage = (value) => {
                const clean = value === null || value === undefined ? '' : String(value).trim();

                if (!clean) {
                    return '';
                }

                if (clean.startsWith('http://') || clean.startsWith('https://') || clean.startsWith('data:image')) {
                    return clean;
                }

                if (clean.startsWith('/storage/')) {
                    return clean;
                }

                return `/storage/${clean.replace(/^\/+/, '')}`;
            };

            const setPreview = (src) => {
                if (!src) {
                    previewImage.removeAttribute('src');
                    previewWrap.hidden = true;
                    return;
                }

                previewImage.src = src;
                previewWrap.hidden = false;
            };

            const syncPreview = () => {
                const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;

                if (file) {
                    const objectUrl = window.URL.createObjectURL(file);

                    previewImage.onload = () => {
                        window.URL.revokeObjectURL(objectUrl);
                    };

                    setPreview(objectUrl);
                    removeInput.value = '0';
                    return;
                }

                const currentValue = currentInput.value.trim();
                setPreview(removeInput.value === '1' ? '' : resolvePublicImage(currentValue));
            };

            fileInput.addEventListener('change', () => {
                removeInput.value = '0';
                syncPreview();
            });

            if (previewRemove) {
                previewRemove.addEventListener('click', () => {
                    fileInput.value = '';
                    currentInput.value = '';
                    removeInput.value = '1';
                    syncPreview();
                });
            }

            syncPreview();
        });
    };

    const bindCompanyImagePreviews = (root = document) => {
        root.querySelectorAll('[data-company-image-input]').forEach((input) => {
            if (input.dataset.companyImageBound === '1') {
                return;
            }

            const target = input.dataset.companyImageTarget;
            const preview = target ? root.querySelector(`[data-company-image-preview="${target}"]`) : null;
            const image = preview?.querySelector('[data-company-image-preview-img]');
            const empty = preview?.querySelector('[data-company-image-preview-empty]');

            if (!preview || !image || !empty) {
                return;
            }

            input.dataset.companyImageBound = '1';

            let objectUrl = null;

            const showPreview = (src, nextObjectUrl = null) => {
                if (objectUrl) {
                    window.URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }

                if (!src) {
                    image.removeAttribute('src');
                    image.hidden = true;
                    empty.hidden = false;
                    return;
                }

                image.src = src;
                image.hidden = false;
                empty.hidden = true;
                objectUrl = nextObjectUrl;
            };

            input.addEventListener('change', () => {
                const file = input.files?.[0];

                const imageExtensionPattern = /\.(png|jpe?g|webp|svg|ico)$/i;

                if (!file || (!file.type.startsWith('image/') && !imageExtensionPattern.test(file.name || ''))) {
                    showPreview('');
                    return;
                }

                const nextObjectUrl = window.URL.createObjectURL(file);
                image.onload = () => {
                    if (objectUrl) {
                        window.URL.revokeObjectURL(objectUrl);
                        objectUrl = null;
                    }
                };
                showPreview(nextObjectUrl, nextObjectUrl);
            });
        });
    };

    const bindProductGalleryImagePreviews = (root = document) => {
        root.querySelectorAll('[data-product-gallery-field]').forEach((field) => {
            if (field.dataset.bound === '1') {
                return;
            }

            const fileInput = field.querySelector('[data-product-gallery-files]');
            const previewWrap = field.querySelector('[data-product-gallery-upload-preview-wrap]');
            const previewList = field.querySelector('[data-product-gallery-upload-preview]');

            if (!fileInput || !previewWrap || !previewList) {
                return;
            }

            field.dataset.bound = '1';

            const setSelectedFiles = (files) => {
                const dataTransfer = new DataTransfer();
                files.forEach((file) => dataTransfer.items.add(file));
                fileInput.files = dataTransfer.files;
            };

            const clearPreview = () => {
                previewList.innerHTML = '';
                previewWrap.hidden = true;
            };

            const syncUploadPreview = () => {
                const files = Array.from(fileInput.files || []);

                clearPreview();

                if (!files.length) {
                    return;
                }

                files.forEach((file) => {
                    if (!file.type.startsWith('image/')) {
                        return;
                    }

                    const objectUrl = window.URL.createObjectURL(file);
                    const item = document.createElement('div');
                    item.className = 'cms-preview-wrapper product-gallery-upload-preview';

                    const image = document.createElement('img');
                    image.className = 'cms-image-preview';
                    image.alt = `${file.name} preview`;
                    image.src = objectUrl;
                    image.onload = () => window.URL.revokeObjectURL(objectUrl);

                    const meta = document.createElement('span');
                    meta.className = 'product-gallery-upload-meta';
                    meta.textContent = file.name;

                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'product-gallery-upload-remove';
                    removeButton.textContent = 'Remove';
                    removeButton.addEventListener('click', () => {
                        const remainingFiles = Array.from(fileInput.files || []).filter((selectedFile) => selectedFile !== file);
                        setSelectedFiles(remainingFiles);
                        syncUploadPreview();
                    });

                    item.append(image, meta, removeButton);
                    previewList.append(item);
                });

                previewWrap.hidden = previewList.children.length === 0;
            };

            fileInput.addEventListener('change', syncUploadPreview);

            field.querySelectorAll('[data-product-gallery-remove]').forEach((checkbox) => {
                checkbox.addEventListener('change', () => {
                    checkbox.closest('.product-gallery-existing-preview')?.classList.toggle('is-marked-remove', checkbox.checked);
                });
            });
        });
    };

    const bindProductDetailGalleries = (root = document) => {
        root.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
            if (gallery.dataset.bound === '1') {
                return;
            }

            const mainImage = gallery.querySelector('[data-product-main-image]');
            const thumbContainer = gallery.querySelector('.product-gallery-thumbs');
            const selectedImageInput = document.querySelector('[data-product-selected-image-input]');

            if (!mainImage || !thumbContainer) {
                return;
            }

            gallery.dataset.bound = '1';

            let thumbs = Array.from(gallery.querySelectorAll('[data-product-gallery-thumb]'));
            let defaultPreview = mainImage.dataset.defaultPreview || mainImage.getAttribute('src') || '';
            let activeThumb = thumbs.find((thumb) => thumb.classList.contains('is-active')) || thumbs[0] || null;
            let pinnedThumb = null;
            let hoverThumb = null;

            const uniqueImages = (images) => Array.from(new Set((images || []).map((image) => String(image || '').trim()).filter(Boolean)));

            const updateSelectedImage = (src) => {
                if (selectedImageInput && src) {
                    selectedImageInput.value = src;
                }
            };

            const syncThumbState = (selectedThumb) => {
                thumbs.forEach((thumb) => {
                    const isActive = thumb === selectedThumb;

                    thumb.classList.toggle('is-active', isActive);
                    thumb.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
            };

            const setMainPreview = (src, selectedThumb = null, commit = false) => {
                if (!src) {
                    return;
                }

                mainImage.src = src;
                syncThumbState(selectedThumb);

                if (commit) {
                    updateSelectedImage(src);
                }
            };

            const restoreDefaultPreview = () => {
                if (pinnedThumb) {
                    const pinnedSrc = pinnedThumb.dataset.previewSrc || defaultPreview;

                    setMainPreview(pinnedSrc, pinnedThumb, true);
                    return;
                }

                activeThumb = thumbs[0] || null;
                setMainPreview(defaultPreview, activeThumb, true);
            };

            const bindThumb = (thumb) => {
                if (thumb.dataset.galleryBound === '1') {
                    return;
                }

                thumb.dataset.galleryBound = '1';
                thumb.addEventListener('pointerenter', () => {
                    const src = thumb.dataset.previewSrc;

                    if (!src) {
                        return;
                    }

                    hoverThumb = thumb;
                    activeThumb = thumb;
                    setMainPreview(src, thumb);
                });

                thumb.addEventListener('pointerleave', (event) => {
                    if (hoverThumb !== thumb) {
                        return;
                    }

                    hoverThumb = null;
                    restoreDefaultPreview();
                });

                thumb.addEventListener('click', () => {
                    const src = thumb.dataset.previewSrc;

                    if (!src) {
                        return;
                    }

                    pinnedThumb = thumb;
                    activeThumb = thumb;
                    hoverThumb = null;
                    setMainPreview(src, thumb, true);
                });
            };

            const refreshThumbs = () => {
                thumbs = Array.from(gallery.querySelectorAll('[data-product-gallery-thumb]'));
                thumbs.forEach(bindThumb);
                activeThumb = thumbs.find((thumb) => thumb.classList.contains('is-active')) || thumbs[0] || null;
                syncThumbState(activeThumb);
            };

            const renderImages = (images, preferredImage = '') => {
                const nextImages = uniqueImages(images);

                if (!nextImages.length) {
                    return;
                }

                const selectedImage = nextImages.includes(preferredImage) ? preferredImage : nextImages[0];
                thumbContainer.innerHTML = nextImages.map((image, index) => `
                    <button
                        type="button"
                        class="product-gallery-thumb ${image === selectedImage ? 'is-active' : ''}"
                        data-product-gallery-thumb
                        data-preview-src="${escapeHtml(image)}"
                        aria-label="View image ${index + 1}"
                        aria-pressed="${image === selectedImage ? 'true' : 'false'}"
                    >
                        <img src="${escapeHtml(image)}" alt="Product thumbnail ${index + 1}">
                    </button>
                `).join('');

                defaultPreview = selectedImage;
                mainImage.dataset.defaultPreview = selectedImage;
                pinnedThumb = null;
                hoverThumb = null;
                refreshThumbs();
                setMainPreview(selectedImage, activeThumb, true);
            };

            gallery.productGallerySetImages = renderImages;

            mainImage.addEventListener('pointerleave', () => {
                if (!pinnedThumb) {
                    restoreDefaultPreview();
                }
            });

            refreshThumbs();
            restoreDefaultPreview();
        });
    };

    const bindProductVariantPickers = (root = document) => {
        root.querySelectorAll('[data-product-variant-picker]').forEach((picker) => {
            if (picker.dataset.bound === '1') {
                return;
            }

            const colorOptions = picker.querySelector('[data-product-color-options]');
            const sizeOptions = picker.querySelector('[data-product-size-options]');
            const colorStatus = picker.querySelector('[data-product-variant-color-status]');
            const sizeStatus = picker.querySelector('[data-product-variant-size-status]');
            const stockNote = picker.querySelector('[data-product-variant-stock-note]');
            const form = picker.closest('form');
            const variantIdInput = form?.querySelector('[data-product-variant-id-input]');
            const colorNameInput = form?.querySelector('[data-product-color-name-input]');
            const colorCodeInput = form?.querySelector('[data-product-color-code-input]');
            const sizeLabelInput = form?.querySelector('[data-product-size-label-input]');
            const selectedImageInput = form?.querySelector('[data-product-selected-image-input]');
            const priceEl = form?.querySelector('[data-product-detail-price]');
            const originalPriceEl = form?.querySelector('[data-product-detail-original-price]');
            const discountEl = form?.querySelector('[data-product-detail-discount]');
            const stockEl = form?.querySelector('[data-product-detail-stock]');
            const stepper = form?.querySelector('[data-product-qty-stepper]');
            const addToCartButton = form?.querySelector('[data-product-add-to-cart]');
            const buyNowButton = form?.querySelector('[data-product-buy-now]');
            const galleryRoot = document.querySelector('[data-product-gallery]');
            const wishlistVariantIdInput = document.querySelector('[data-product-wishlist-variant-id-input]');

            if (!colorOptions || !sizeOptions) {
                return;
            }

            const groups = (() => {
                try {
                    return Array.isArray(JSON.parse(picker.dataset.variantGroups || '[]')) ? JSON.parse(picker.dataset.variantGroups || '[]') : [];
                } catch (error) {
                    return [];
                }
            })();

            if (!groups.length) {
                return;
            }

            picker.dataset.bound = '1';

            const basePrice = Number.parseFloat(picker.dataset.basePrice || '0') || 0;
            const baseOriginalPrice = Number.parseFloat(picker.dataset.baseOriginalPrice || '0') || 0;
            const hasSale = picker.dataset.hasSale === '1';
            const stockLabel = picker.dataset.stockLabel || 'In stock';
            const outOfStockLabel = picker.dataset.outOfStockLabel || 'Out of stock';
            const addToCartLabel = addToCartButton?.textContent || 'Add to cart';
            const buyNowLabel = buyNowButton?.textContent || 'Buy now';

            const state = {
                colorName: '',
                sizeLabel: '',
                variant: null,
            };
            let lastGalleryColor = '';

            const getGroupByColor = (colorName) => groups.find((group) => group.color_name === colorName) || null;

            const getVariantForSize = (group, sizeLabel) => {
                if (!group) {
                    return null;
                }

                return group.sizes.find((size) => size.size_label === sizeLabel) || null;
            };

            const isPurchasableSize = (size) => Boolean(size?.is_active && (size.is_purchasable || !size.track_inventory || size.allow_backorder || Number(size.stock_quantity || 0) > 0));

            const getSelectableSize = (group) => group?.sizes.find((size) => isPurchasableSize(size))
                || group?.sizes[0]
                || null;

            const getSelectableGroup = () => groups.find((group) => group.sizes.some((size) => isPurchasableSize(size)))
                || groups[0]
                || null;

            const normalizeColor = (value) => {
                const clean = String(value || '').trim();

                if (/^#?[0-9a-fA-F]{3,8}$/.test(clean)) {
                    return clean.startsWith('#') ? clean : `#${clean}`;
                }

                return '#f5eee9';
            };

            const setQuantityMax = (stock) => {
                if (!stepper) {
                    return;
                }

                const maxQuantity = Math.max(1, Number.parseInt(String(stock || 0), 10) || 1);
                stepper.dataset.maxQuantity = String(maxQuantity);
                stepper.dispatchEvent(new CustomEvent('product:qty-max-changed', { bubbles: true }));
            };

            groups.forEach((group) => {
                [...(group.gallery_images || []), group.main_image].filter(Boolean).forEach((src) => {
                    const image = new Image();
                    image.src = src;
                });
            });

            const syncVariantFields = () => {
                const variant = state.variant;
                const group = getGroupByColor(state.colorName);
                const stock = variant ? Number(variant.stock_quantity || 0) : 0;
                const isAvailable = Boolean(variant && isPurchasableSize(variant));
                const price = variant ? basePrice + Number(variant.price_adjustment || 0) : basePrice;
                const originalPrice = variant ? baseOriginalPrice + Number(variant.price_adjustment || 0) : baseOriginalPrice;
                const discount = hasSale && originalPrice > 0 && price >= 0 ? Math.max(0, Math.round(((originalPrice - price) / originalPrice) * 100)) : 0;

                if (group && state.colorName !== lastGalleryColor && typeof galleryRoot?.productGallerySetImages === 'function') {
                    const images = Array.isArray(group.gallery_images) && group.gallery_images.length
                        ? group.gallery_images
                        : [group.main_image].filter(Boolean);

                    galleryRoot.productGallerySetImages(images, group.main_image || images[0] || '');
                    lastGalleryColor = state.colorName;
                }

                if (selectedImageInput && group?.main_image && !selectedImageInput.value) {
                    selectedImageInput.value = group.main_image;
                }

                if (variantIdInput) {
                    variantIdInput.value = variant?.id ? String(variant.id) : '';
                }

                if (wishlistVariantIdInput) {
                    wishlistVariantIdInput.value = variant?.id ? String(variant.id) : '';
                }

                if (colorNameInput) {
                    colorNameInput.value = state.colorName || '';
                }

                if (colorCodeInput) {
                    colorCodeInput.value = variant?.color_code || '';
                }

                if (sizeLabelInput) {
                    sizeLabelInput.value = state.sizeLabel || '';
                }

                if (priceEl) {
                    priceEl.textContent = `₹${Math.round(price).toLocaleString('en-IN')}`;
                }

                if (originalPriceEl) {
                    originalPriceEl.textContent = `₹${Math.round(originalPrice).toLocaleString('en-IN')}`;
                    originalPriceEl.hidden = !hasSale || originalPrice <= price;
                }

                if (discountEl) {
                    discountEl.textContent = discount > 0 ? `-${discount}%` : '';
                    discountEl.hidden = discount <= 0;
                }

                if (stockEl) {
                    stockEl.textContent = isAvailable ? stockLabel : outOfStockLabel;
                    stockEl.classList.toggle('is-in-stock', isAvailable);
                    stockEl.classList.toggle('is-out-stock', !isAvailable);
                }

                if (stockNote) {
                    stockNote.textContent = isAvailable
                        ? (variant?.track_inventory === false ? stockLabel : `Stock: ${stock}`)
                        : outOfStockLabel;
                }

                if (colorStatus) {
                    colorStatus.textContent = state.colorName || 'Select a color';
                }

                if (sizeStatus) {
                    sizeStatus.textContent = state.sizeLabel || 'Select a size';
                }

                setQuantityMax(variant?.allow_backorder || variant?.track_inventory === false ? 999 : stock);

                if (addToCartButton) {
                    addToCartButton.disabled = !isAvailable;
                    addToCartButton.textContent = isAvailable ? addToCartLabel : outOfStockLabel;
                }

                if (buyNowButton) {
                    buyNowButton.disabled = !isAvailable;
                    buyNowButton.textContent = isAvailable ? buyNowLabel : outOfStockLabel;
                }
            };

            const renderColors = () => {
                colorOptions.innerHTML = groups.map((group) => {
                    const isActive = group.color_name === state.colorName;
                    const colorCode = normalizeColor(group.color_code);

                    return `
                        <button type="button" class="product-variant-chip product-variant-chip--color ${isActive ? 'is-selected' : ''}" data-product-variant-color data-color-name="${escapeHtml(group.color_name)}" data-color-code="${escapeHtml(colorCode)}" title="${escapeHtml(group.color_name)}" aria-label="Select ${escapeHtml(group.color_name)} color" aria-pressed="${isActive ? 'true' : 'false'}">
                            <span class="product-variant-swatch" style="background:${escapeHtml(colorCode)}"></span>
                        </button>
                    `;
                }).join('');
            };

            const renderSizes = () => {
                const group = getGroupByColor(state.colorName);
                const sizes = group?.sizes || [];

                sizeOptions.innerHTML = sizes.map((size) => {
                    const isActive = state.sizeLabel === size.size_label;
                    const isDisabled = !isPurchasableSize(size);

                    return `
                        <button type="button" class="product-variant-chip product-variant-chip--size ${isActive ? 'is-selected' : ''}" data-product-variant-size data-size-label="${escapeHtml(size.size_label)}" aria-pressed="${isActive ? 'true' : 'false'}" ${isDisabled ? 'disabled aria-disabled="true"' : ''}>
                            <span>${escapeHtml(size.size_label)}</span>
                            ${isDisabled ? '<small>Out</small>' : ''}
                        </button>
                    `;
                }).join('');
            };

            const setSelection = (colorName, sizeLabel) => {
                const group = getGroupByColor(colorName);
                const size = getVariantForSize(group, sizeLabel) || getSelectableSize(group);

                if (!group || !size) {
                    return;
                }

                state.colorName = group.color_name;
                state.sizeLabel = size.size_label;
                state.variant = size;

                renderColors();
                renderSizes();
                syncVariantFields();
            };

            picker.addEventListener('click', (event) => {
                const colorButton = event.target.closest('[data-product-variant-color]');
                const sizeButton = event.target.closest('[data-product-variant-size]');

                if (colorButton) {
                    const colorName = colorButton.dataset.colorName || '';
                    const group = getGroupByColor(colorName);
                    const nextSize = getSelectableSize(group);

                    if (group && nextSize) {
                        setSelection(group.color_name, nextSize.size_label);
                    }

                    return;
                }

                if (sizeButton && !sizeButton.disabled) {
                    const group = getGroupByColor(state.colorName);
                    const nextVariant = getVariantForSize(group, sizeButton.dataset.sizeLabel || '');

                    if (nextVariant) {
                        setSelection(state.colorName, nextVariant.size_label);
                    }
                }
            });

            const initialGroup = getGroupByColor(picker.dataset.initialColor || '') || getSelectableGroup();
            const initialSize = getSelectableSize(initialGroup);

            if (initialGroup && initialSize) {
                setSelection(initialGroup.color_name, initialSize.size_label);
            }
        });
    };

    const bindProductQuantitySteppers = (root = document) => {
        root.querySelectorAll('[data-product-qty-stepper]').forEach((stepper) => {
            if (stepper.dataset.bound === '1') {
                return;
            }

            const decreaseButton = stepper.querySelector('[data-product-qty-decrease]');
            const increaseButton = stepper.querySelector('[data-product-qty-increase]');
            const display = stepper.querySelector('[data-product-qty-display]');
            const hiddenInput = stepper.querySelector('[data-product-qty-input]');

            if (!decreaseButton || !increaseButton || !display || !hiddenInput) {
                return;
            }

            stepper.dataset.bound = '1';

            const clampQuantity = (value) => {
                const rawMax = Number.parseInt(stepper.dataset.maxQuantity || '0', 10);
                const maxQuantity = Number.isFinite(rawMax) && rawMax > 0 ? rawMax : Number.POSITIVE_INFINITY;
                const numericValue = Number.isFinite(value) ? value : 1;

                return Math.max(1, Math.min(numericValue, maxQuantity));
            };

            const readQuantity = () => {
                const current = Number.parseInt(hiddenInput.value || display.value || '1', 10);

                return clampQuantity(Number.isFinite(current) ? current : 1);
            };

            const syncQuantity = (value) => {
                const quantity = clampQuantity(value);

                hiddenInput.value = String(quantity);
                display.value = String(quantity);
                stepper.dataset.quantity = String(quantity);
            };

            syncQuantity(readQuantity());

            stepper.addEventListener('product:qty-max-changed', () => {
                syncQuantity(readQuantity());
            });

            decreaseButton.addEventListener('click', () => {
                syncQuantity(readQuantity() - 1);
            });

            increaseButton.addEventListener('click', () => {
                syncQuantity(readQuantity() + 1);
            });
        });
    };

    const bindProductVariantRepeaters = (root = document) => {
        root.querySelectorAll('[data-product-variant-repeater]').forEach((repeater) => {
            if (repeater.dataset.bound === '1') {
                return;
            }

            const rowsContainer = repeater.querySelector('[data-product-variant-rows]');
            const template = repeater.querySelector('template[data-product-variant-template]');
            const addButton = repeater.querySelector('[data-product-variant-add-row]');

            if (!rowsContainer || !template || !addButton) {
                return;
            }

            repeater.dataset.bound = '1';

            const colorCodePresets = {
                Black: '#000000',
                White: '#ffffff',
                Red: '#d92d20',
                Blue: '#2563eb',
                Green: '#16a34a',
                Yellow: '#facc15',
                Pink: '#f4a6c8',
                Purple: '#7c3aed',
                Orange: '#f97316',
                Brown: '#7c4a2d',
                Beige: '#d6c2a3',
                Grey: '#808080',
                Maroon: '#800000',
                Navy: '#0f172a',
                Gold: '#d4af37',
                Silver: '#c0c0c0',
                Cream: '#fff4d6',
                Peach: '#f6b29b',
                Mustard: '#d4a017',
                Teal: '#0f766e',
                Olive: '#708238',
            };

            const getScopedTarget = (field, selector) => {
                const row = field.closest('[data-product-variant-row]');

                return row ? row.querySelector(selector) : null;
            };

            const syncPresetField = (field) => {
                const select = field.querySelector('[data-variant-preset-select]');
                const customInput = field.querySelector('[data-variant-custom-input]');
                const targetSelector = select?.dataset.targetInput || '';
                const targetInput = targetSelector ? getScopedTarget(field, targetSelector) : null;

                if (!select || !customInput || !targetInput) {
                    return;
                }

                const isOther = select.value === 'Other';
                customInput.hidden = !isOther;
                customInput.required = isOther;

                if (!isOther) {
                    customInput.value = '';
                }

                targetInput.value = isOther ? customInput.value.trim() : select.value;

                if (field.dataset.presetType === 'price' && !isOther && select.value === '') {
                    targetInput.value = '';
                }

                if (field.dataset.presetType === 'color' && !isOther && select.value) {
                    const colorCodeInput = getScopedTarget(field, '[data-color-code-input]');

                    if (colorCodeInput && !colorCodeInput.value.trim() && colorCodePresets[select.value]) {
                        colorCodeInput.value = colorCodePresets[select.value];
                    }
                }
            };

            const bindPresetFields = (root = repeater) => {
                root.querySelectorAll('[data-variant-preset-field]').forEach((field) => {
                    if (field.dataset.presetBound === '1') {
                        syncPresetField(field);
                        return;
                    }

                    const select = field.querySelector('[data-variant-preset-select]');
                    const customInput = field.querySelector('[data-variant-custom-input]');

                    if (!select || !customInput) {
                        return;
                    }

                    field.dataset.presetBound = '1';

                    select.addEventListener('change', () => syncPresetField(field));
                    customInput.addEventListener('input', () => syncPresetField(field));
                    syncPresetField(field);
                });
            };

            const resolveVariantPreviewSrc = (value) => {
                const clean = String(value || '').trim();

                if (!clean) {
                    return '';
                }

                if (clean.startsWith('http://') || clean.startsWith('https://') || clean.startsWith('data:image') || clean.startsWith('blob:')) {
                    return clean;
                }

                if (clean.startsWith('/storage/')) {
                    return clean;
                }

                return `/storage/${clean.replace(/^\/+/, '')}`;
            };

            const readGalleryUrls = (textarea) => String(textarea?.value || '')
                .split(/\r\n|\r|\n/)
                .map((url) => url.trim())
                .filter(Boolean);

            const writeGalleryUrls = (textarea, urls) => {
                if (textarea) {
                    textarea.value = urls.join('\n');
                }
            };

            const buildVariantPreviewCard = (src, label, removable = false, onRemove = null) => {
                const card = document.createElement('div');
                card.className = 'variant-preview-card';

                const image = document.createElement('img');
                image.src = src;
                image.alt = label;
                image.loading = 'lazy';
                image.addEventListener('error', () => {
                    card.remove();
                });
                card.appendChild(image);

                if (removable) {
                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'variant-preview-remove preview-remove-btn';
                    removeButton.setAttribute('aria-label', `Remove ${label}`);
                    removeButton.textContent = '✕';
                    removeButton.addEventListener('click', () => {
                        if (typeof onRemove === 'function') {
                            onRemove();
                        }
                    });
                    card.appendChild(removeButton);
                }

                return card;
            };

            const setVariantFiles = (input, files) => {
                if (!input || typeof DataTransfer === 'undefined') {
                    return;
                }

                const transfer = new DataTransfer();
                files.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;
            };

            const bindVariantImagePreviews = (root = repeater) => {
                const rows = root.matches?.('[data-product-variant-row]')
                    ? [root]
                    : Array.from(root.querySelectorAll('[data-product-variant-row]'));

                rows.forEach((row) => {
                    if (row.dataset.variantPreviewBound === '1') {
                        row.dispatchEvent(new CustomEvent('variant:preview-sync'));
                        return;
                    }

                    const mainUrlInput = row.querySelector('[name$="[main_image]"]');
                    const mainCurrentInput = row.querySelector('[name$="[main_image_current]"]');
                    const mainFileInput = row.querySelector('[name$="[main_image_file]"]');
                    const mainRemoveInput = row.querySelector('[name$="[main_image_remove]"]');
                    const mainPreview = row.querySelector('[data-variant-main-preview]');
                    const galleryTextarea = row.querySelector('[name$="[gallery_images]"]');
                    const galleryFileInput = row.querySelector('[name$="[gallery_image_files][]"]');
                    const galleryPreview = row.querySelector('[data-variant-gallery-preview]');

                    if (!mainPreview || !galleryPreview) {
                        return;
                    }

                    row.dataset.variantPreviewBound = '1';

                    let mainObjectUrl = '';
                    let galleryObjectUrls = [];

                    const clearMainObjectUrl = () => {
                        if (mainObjectUrl) {
                            window.URL.revokeObjectURL(mainObjectUrl);
                            mainObjectUrl = '';
                        }
                    };

                    const clearGalleryObjectUrls = () => {
                        galleryObjectUrls.forEach((url) => window.URL.revokeObjectURL(url));
                        galleryObjectUrls = [];
                    };

                    const showEmpty = (container, text = 'No preview selected') => {
                        container.innerHTML = '';
                        const empty = document.createElement('span');
                        empty.className = 'variant-preview-empty';
                        empty.textContent = text;
                        container.appendChild(empty);
                    };

                    const syncMainPreview = () => {
                        clearMainObjectUrl();
                        mainPreview.innerHTML = '';

                        const file = mainFileInput?.files?.[0] || null;
                        const isRemoved = Boolean(mainRemoveInput?.checked);
                        let src = '';

                        if (file && file.type.startsWith('image/')) {
                            mainObjectUrl = window.URL.createObjectURL(file);
                            src = mainObjectUrl;
                        } else if (!isRemoved) {
                            src = resolveVariantPreviewSrc(mainUrlInput?.value || mainCurrentInput?.value || '');
                        }

                        if (!src) {
                            showEmpty(mainPreview);
                            return;
                        }

                        mainPreview.appendChild(buildVariantPreviewCard(src, 'Variant main image', true, () => {
                            clearMainObjectUrl();

                            if (mainFileInput) {
                                mainFileInput.value = '';
                            }

                            if (mainUrlInput) {
                                mainUrlInput.value = '';
                            }

                            if (mainCurrentInput) {
                                mainCurrentInput.value = '';
                            }

                            if (mainRemoveInput) {
                                mainRemoveInput.checked = true;
                            }

                            syncMainPreview();
                        }));
                    };

                    const syncGalleryPreview = () => {
                        clearGalleryObjectUrls();
                        galleryPreview.innerHTML = '';

                        const urlItems = readGalleryUrls(galleryTextarea);
                        const fileItems = Array.from(galleryFileInput?.files || []).filter((file) => file.type.startsWith('image/'));
                        const previewItems = [];

                        urlItems.forEach((url) => {
                            previewItems.push({
                                src: resolveVariantPreviewSrc(url),
                                label: 'Variant gallery image',
                                removable: true,
                                onRemove: () => {
                                    writeGalleryUrls(galleryTextarea, readGalleryUrls(galleryTextarea).filter((item) => item !== url));
                                    syncGalleryPreview();
                                },
                            });
                        });

                        fileItems.forEach((file) => {
                            const src = window.URL.createObjectURL(file);
                            galleryObjectUrls.push(src);
                            previewItems.push({
                                src,
                                label: file.name || 'Uploaded gallery image',
                                removable: true,
                                onRemove: () => {
                                    setVariantFiles(galleryFileInput, Array.from(galleryFileInput.files || []).filter((selectedFile) => selectedFile !== file));
                                    syncGalleryPreview();
                                },
                            });
                        });

                        if (!previewItems.length) {
                            showEmpty(galleryPreview);
                            return;
                        }

                        previewItems.forEach((item) => {
                            galleryPreview.appendChild(buildVariantPreviewCard(item.src, item.label, item.removable, item.onRemove));
                        });
                    };

                    mainUrlInput?.addEventListener('input', () => {
                        if (mainRemoveInput) {
                            mainRemoveInput.checked = false;
                        }
                        syncMainPreview();
                    });
                    mainFileInput?.addEventListener('change', () => {
                        if (mainRemoveInput) {
                            mainRemoveInput.checked = false;
                        }
                        syncMainPreview();
                    });
                    mainRemoveInput?.addEventListener('change', syncMainPreview);
                    galleryTextarea?.addEventListener('input', syncGalleryPreview);
                    galleryFileInput?.addEventListener('change', syncGalleryPreview);
                    row.addEventListener('variant:preview-sync', () => {
                        syncMainPreview();
                        syncGalleryPreview();
                    });

                    syncMainPreview();
                    syncGalleryPreview();
                });
            };

            const variantFieldValue = (row, suffix) => {
                const field = row.querySelector(`[name$="[${suffix}]"]`);

                if (!field) {
                    return '';
                }

                if (field.type === 'checkbox') {
                    return field.checked ? '1' : '0';
                }

                return String(field.value || '').trim();
            };

            const updateVariantSummary = (row) => {
                const color = variantFieldValue(row, 'color_name') || 'Color';
                const size = variantFieldValue(row, 'size_label') || 'Size';
                const sku = variantFieldValue(row, 'sku') || 'No SKU';
                const stock = Number.parseInt(variantFieldValue(row, 'stock_quantity') || '0', 10);
                const threshold = Number.parseInt(variantFieldValue(row, 'low_stock_threshold') || '5', 10);
                const active = variantFieldValue(row, 'is_active') === '1';
                const stockBadge = row.querySelector('[data-variant-summary-stock-badge]');
                const activeBadge = row.querySelector('[data-variant-summary-active]');

                const stockLabel = stock <= 0 ? 'Out of stock' : (stock <= threshold ? 'Low stock' : 'In Stock');

                row.querySelector('[data-variant-summary-title]')?.replaceChildren(document.createTextNode(`${color} / ${size}`));
                row.querySelector('[data-variant-summary-sku]')?.replaceChildren(document.createTextNode(`SKU: ${sku}`));
                row.querySelector('[data-variant-summary-stock]')?.replaceChildren(document.createTextNode(`Stock: ${Number.isFinite(stock) ? stock : 0}`));

                if (stockBadge) {
                    stockBadge.textContent = stockLabel;
                    stockBadge.classList.toggle('is-danger', stock <= 0);
                    stockBadge.classList.toggle('is-warning', stock > 0 && stock <= threshold);
                    stockBadge.classList.toggle('is-positive', stock > threshold);
                }

                if (activeBadge) {
                    activeBadge.textContent = active ? 'Active' : 'Inactive';
                    activeBadge.classList.toggle('is-positive', active);
                    activeBadge.classList.toggle('is-neutral', !active);
                }
            };

            const bindVariantSummaries = (root = repeater) => {
                const rows = root.matches?.('[data-product-variant-row]')
                    ? [root]
                    : Array.from(root.querySelectorAll('[data-product-variant-row]'));

                rows.forEach((row) => {
                    if (row.dataset.summaryBound !== '1') {
                        row.dataset.summaryBound = '1';
                        row.addEventListener('input', () => updateVariantSummary(row));
                        row.addEventListener('change', () => updateVariantSummary(row));
                    }

                    updateVariantSummary(row);
                });
            };

            const reindexRows = () => {
                rowsContainer.querySelectorAll('[data-product-variant-row]').forEach((row, index) => {
                    const title = row.querySelector('.variant-card-title');

                    if (title) {
                        title.textContent = `Variant #${index + 1}`;
                    }

                    const panel = row.querySelector('.variant-card-body');
                    const panelId = `variant-panel-${index}`;

                    if (panel) {
                        panel.id = panelId;
                    }

                    row.querySelectorAll('[data-bs-target]').forEach((trigger) => {
                        if (trigger.getAttribute('data-bs-target')?.startsWith('#variant-panel-')) {
                            trigger.setAttribute('data-bs-target', `#${panelId}`);
                            trigger.setAttribute('aria-controls', panelId);
                        }
                    });

                    row.querySelectorAll('[name]').forEach((field) => {
                        field.name = field.name.replace(/variants\[\d+\]/, `variants[${index}]`);

                        if (field.name.endsWith('[sort_order]')) {
                            field.value = String(index);
                        }
                    });
                });
            };

            const appendRow = () => {
                const index = rowsContainer.querySelectorAll('[data-product-variant-row]').length;
                const markup = template.innerHTML
                    .replaceAll('__INDEX__', String(index))
                    .replaceAll('__NUMBER__', String(index + 1));
                const wrapper = document.createElement('div');
                wrapper.innerHTML = markup.trim();

                const row = wrapper.firstElementChild;

                if (row) {
                    rowsContainer.appendChild(row);
                    reindexRows();
                    bindPresetFields(row);
                    bindVariantImagePreviews(row);
                    bindVariantSummaries(row);
                }
            };

            addButton.addEventListener('click', () => {
                appendRow();
            });

            repeater.addEventListener('click', (event) => {
                const removeButton = event.target.closest('[data-product-variant-remove-row]');

                if (!removeButton) {
                    return;
                }

                const row = removeButton.closest('[data-product-variant-row]');

                if (!row) {
                    return;
                }

                const rows = rowsContainer.querySelectorAll('[data-product-variant-row]');

                if (rows.length <= 1) {
                    row.querySelectorAll('select').forEach((select) => {
                        select.selectedIndex = 0;
                    });

                    row.querySelectorAll('input').forEach((input) => {
                        if (input.type === 'checkbox') {
                            input.checked = true;
                            return;
                        }

                        if (input.name.endsWith('[stock_quantity]')) {
                            input.value = '0';
                            return;
                        }

                        if (input.name.endsWith('[sort_order]')) {
                            input.value = '0';
                            return;
                        }

                        if (input.type !== 'hidden') {
                            input.value = '';
                            return;
                        }

                        if (!input.name.endsWith('[id]') && !input.name.endsWith('[sort_order]')) {
                            input.value = '';
                        }
                    });
                    bindPresetFields(row);
                    bindVariantImagePreviews(row);
                    bindVariantSummaries(row);
                    return;
                }

                row.remove();
                reindexRows();
                bindVariantSummaries();
            });

            document.querySelectorAll('[data-product-variant-add-sticky]').forEach((stickyAddButton) => {
                if (stickyAddButton.dataset.bound === '1') {
                    return;
                }

                stickyAddButton.dataset.bound = '1';
                stickyAddButton.addEventListener('click', () => {
                    const sectionTarget = stickyAddButton.dataset.productVariantSection;
                    const section = sectionTarget ? document.querySelector(sectionTarget) : null;

                    if (section && window.bootstrap?.Collapse) {
                        window.bootstrap.Collapse.getOrCreateInstance(section, { toggle: false }).show();
                    }

                    addButton.click();
                    const lastRow = rowsContainer.querySelector('[data-product-variant-row]:last-child');
                    const body = lastRow?.querySelector('.variant-card-body');

                    if (body && window.bootstrap?.Collapse) {
                        window.bootstrap.Collapse.getOrCreateInstance(body, { toggle: false }).show();
                    }

                    lastRow?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            });

            reindexRows();
            bindPresetFields();
            bindVariantImagePreviews();
            bindVariantSummaries();
        });
    };

    const bindProductReviewToggles = (root = document) => {
        const reviewViewAllButton = root.querySelector('[data-review-view-all]');
        const reviewExtra = root.querySelector('[data-review-extra]');

        if (!reviewViewAllButton || !reviewExtra || reviewViewAllButton.dataset.bound === '1') {
            return;
        }

        reviewViewAllButton.dataset.bound = '1';

        reviewViewAllButton.addEventListener('click', () => {
            reviewExtra.hidden = false;
            reviewViewAllButton.hidden = true;
        });
    };

    const formatFileSize = (bytes) => {
        if (!Number.isFinite(bytes) || bytes < 0) {
            return '';
        }

        const units = ['B', 'KB', 'MB', 'GB'];
        let size = bytes;
        let unitIndex = 0;

        while (size >= 1024 && unitIndex < units.length - 1) {
            size /= 1024;
            unitIndex += 1;
        }

        return `${unitIndex === 0 ? Math.round(size) : size.toFixed(size >= 10 ? 0 : 1)} ${units[unitIndex]}`;
    };

    const bindReviewMediaPickers = (root = document) => {
        root.querySelectorAll('[data-review-media-picker]').forEach((picker) => {
            if (picker.dataset.bound === '1') {
                return;
            }

            const imageInput = picker.querySelector('[data-review-media-images-input]');
            const videoInput = picker.querySelector('[data-review-media-video-input]');
            const imagePreview = picker.querySelector('[data-review-media-images-preview]');
            const videoPreview = picker.querySelector('[data-review-media-video-preview]');
            const message = picker.querySelector('[data-review-media-message]');
            const imageCount = picker.querySelector('[data-review-media-images-count]');
            const videoState = picker.querySelector('[data-review-media-video-state]');
            const imagePreviewBlock = imagePreview?.closest('.review-media-preview-block');
            const videoPreviewBlock = videoPreview?.closest('.review-media-preview-block');

            if (!imageInput || !videoInput || !imagePreview || !videoPreview) {
                return;
            }

            picker.dataset.bound = '1';

            let imageFiles = [];
            let videoFile = null;
            const objectUrls = [];
            let videoUrl = '';

            const clearObjectUrls = () => {
                while (objectUrls.length) {
                    const url = objectUrls.pop();
                    window.URL.revokeObjectURL(url);
                }

                if (videoUrl) {
                    window.URL.revokeObjectURL(videoUrl);
                    videoUrl = '';
                }
            };

            const syncImageInput = () => {
                const transfer = new DataTransfer();

                imageFiles.forEach((file) => transfer.items.add(file));
                imageInput.files = transfer.files;
            };

            const syncVideoInput = () => {
                const transfer = new DataTransfer();

                if (videoFile) {
                    transfer.items.add(videoFile);
                }

                videoInput.files = transfer.files;
            };

            const updateMessage = () => {
                if (!message) {
                    return;
                }

                if (!imageFiles.length && !videoFile) {
                    message.textContent = 'No media selected.';
                    return;
                }

                const imageLabel = `${imageFiles.length} image${imageFiles.length === 1 ? '' : 's'}`;
                const videoLabel = videoFile ? '1 video' : 'no video';
                message.textContent = `${imageLabel} selected, ${videoLabel} selected.`;
            };

            const renderImages = () => {
                imagePreview.innerHTML = '';

                imageFiles.forEach((file, index) => {
                    const fileUrl = window.URL.createObjectURL(file);
                    objectUrls.push(fileUrl);

                    const card = document.createElement('div');
                    card.className = 'review-media-preview-item';
                    card.innerHTML = `
                        <button type="button" class="review-media-preview-remove" aria-label="Remove ${escapeHtml(file.name)}">×</button>
                        <img src="${escapeHtml(fileUrl)}" alt="${escapeHtml(file.name)} preview">
                        <div class="review-media-preview-meta">
                            <strong>${escapeHtml(file.name)}</strong>
                            <span>${escapeHtml(formatFileSize(file.size))}</span>
                        </div>
                    `;

                    card.querySelector('.review-media-preview-remove')?.addEventListener('click', () => {
                        imageFiles = imageFiles.filter((_, currentIndex) => currentIndex !== index);
                        syncImageInput();
                        render();
                    });

                    imagePreview.appendChild(card);
                });

                if (imagePreviewBlock) {
                    imagePreviewBlock.hidden = imageFiles.length === 0;
                }

                if (imageCount) {
                    imageCount.textContent = `${imageFiles.length} selected`;
                }
            };

            const renderVideo = () => {
                videoPreview.innerHTML = '';

                if (!videoFile) {
                    if (videoPreviewBlock) {
                        videoPreviewBlock.hidden = true;
                    }

                    if (videoState) {
                        videoState.textContent = 'No video selected.';
                    }

                    return;
                }

                videoUrl = window.URL.createObjectURL(videoFile);
                objectUrls.push(videoUrl);

                const card = document.createElement('div');
                card.className = 'review-media-preview-item review-media-preview-item--video';
                card.innerHTML = `
                    <button type="button" class="review-media-preview-remove" aria-label="Remove ${escapeHtml(videoFile.name)}">×</button>
                    <video controls preload="metadata" playsinline src="${escapeHtml(videoUrl)}"></video>
                    <div class="review-media-preview-meta">
                        <strong>${escapeHtml(videoFile.name)}</strong>
                        <span>${escapeHtml(formatFileSize(videoFile.size))}</span>
                    </div>
                `;

                card.querySelector('.review-media-preview-remove')?.addEventListener('click', () => {
                    videoFile = null;
                    syncVideoInput();
                    render();
                });

                videoPreview.appendChild(card);

                if (videoPreviewBlock) {
                    videoPreviewBlock.hidden = false;
                }

                if (videoState) {
                    videoState.textContent = `${videoFile.name} selected.`;
                }
            };

            const render = () => {
                clearObjectUrls();
                renderImages();
                renderVideo();
                updateMessage();
            };

            imageInput.addEventListener('change', () => {
                imageFiles = Array.from(imageInput.files || []);
                syncImageInput();
                render();
            });

            videoInput.addEventListener('change', () => {
                videoFile = videoInput.files && videoInput.files[0] ? videoInput.files[0] : null;
                syncVideoInput();
                render();
            });

            render();
        });
    };

    const bindReviewMediaModal = (root = document) => {
        const modalElement = root.querySelector('[data-review-media-modal]');

        if (!modalElement || modalElement.dataset.bound === '1') {
            return;
        }

        const imageElement = modalElement.querySelector('[data-review-media-modal-image]');
        const videoElement = modalElement.querySelector('[data-review-media-modal-video]');
        const titleElement = modalElement.querySelector('[data-review-media-modal-title]');
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

        const clearMedia = () => {
            if (imageElement) {
                imageElement.hidden = true;
                imageElement.removeAttribute('src');
            }

            if (videoElement) {
                videoElement.pause();
                videoElement.removeAttribute('src');
                videoElement.load();
                videoElement.hidden = true;
            }

            if (titleElement) {
                titleElement.textContent = 'Review media';
            }
        };

        modalElement.dataset.bound = '1';

        modalElement.addEventListener('hidden.bs.modal', clearMedia);

        root.querySelectorAll('[data-review-media-trigger]').forEach((trigger) => {
            if (trigger.dataset.bound === '1') {
                return;
            }

            trigger.dataset.bound = '1';

            trigger.addEventListener('click', () => {
                const mediaType = trigger.dataset.mediaType || 'image';
                const mediaSrc = trigger.dataset.mediaSrc || '';
                const mediaTitle = trigger.dataset.mediaLabel || 'Review media';

                if (!mediaSrc) {
                    return;
                }

                clearMedia();

                if (titleElement) {
                    titleElement.textContent = mediaTitle;
                }

                if (mediaType === 'video' && videoElement) {
                    videoElement.src = mediaSrc;
                    videoElement.hidden = false;
                    modal.show();
                    return;
                }

                if (imageElement) {
                    imageElement.src = mediaSrc;
                    imageElement.hidden = false;
                    modal.show();
                }
            });
        });
    };

    const bindAdminSuccessAlerts = (root = document) => {
        root.querySelectorAll('[data-admin-success-alert]').forEach((alert) => {
            if (alert.dataset.bound === '1') {
                return;
            }

            const closeButton = alert.querySelector('[data-admin-success-alert-close]');
            let dismissTimer = null;
            let removed = false;

            const removeAlert = () => {
                if (removed) {
                    return;
                }

                removed = true;

                if (dismissTimer) {
                    window.clearTimeout(dismissTimer);
                    dismissTimer = null;
                }

                alert.classList.add('is-dismissing');

                window.setTimeout(() => {
                    alert.remove();
                }, 420);
            };

            alert.dataset.bound = '1';

            if (closeButton) {
                closeButton.addEventListener('click', removeAlert);
            }

            dismissTimer = window.setTimeout(removeAlert, 5000);
        });
    };

    const bindCartSuccessAlerts = (root = document) => {
        root.querySelectorAll('[data-cart-success-alert]').forEach((alert) => {
            if (alert.dataset.bound === '1') {
                return;
            }

            alert.dataset.bound = '1';

            const bootstrapAlert = bootstrap.Alert.getOrCreateInstance(alert);
            let dismissTimer = null;
            let removed = false;

            const removeAlert = () => {
                if (removed) {
                    return;
                }

                removed = true;

                if (dismissTimer) {
                    window.clearTimeout(dismissTimer);
                    dismissTimer = null;
                }

                bootstrapAlert.close();
            };

            alert.addEventListener('closed.bs.alert', () => {
                if (dismissTimer) {
                    window.clearTimeout(dismissTimer);
                    dismissTimer = null;
                }
            });

            dismissTimer = window.setTimeout(removeAlert, 3000);
        });
    };

    const bindOrderConfirmationModal = (root = document) => {
        const modal = root.querySelector('[data-order-confirmation-modal]');

        if (!modal || modal.dataset.bound === '1') {
            return;
        }

        modal.dataset.bound = '1';
        bootstrap.Modal.getOrCreateInstance(modal).show();
    };

    const escapeHtml = (value) => {
        const span = document.createElement('span');
        span.textContent = value === null || value === undefined ? '' : String(value);
        return span.innerHTML;
    };

    const resolveCmsAsset = (value) => {
        const clean = value === null || value === undefined ? '' : String(value).trim();

        if (!clean) {
            return '';
        }

        if (clean.startsWith('http://') || clean.startsWith('https://') || clean.startsWith('data:image')) {
            return clean;
        }

        if (clean.startsWith('/storage/')) {
            return clean;
        }

        return `/storage/${clean.replace(/^\/+/, '')}`;
    };

    const normalizeMoney = (value) => {
        if (value === null || value === undefined || value === '') {
            return 0;
        }

        if (typeof value === 'number') {
            return value;
        }

        const clean = String(value).replace(/[,\s₹]/g, '');
        const numeric = Number(clean);

        return Number.isFinite(numeric) ? numeric : 0;
    };

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const cartStoreUrl = window.AaranyaRoutes?.cartStore || '/cart';

    const readCmsPath = (snapshot, path) => {
        if (!snapshot || !path) {
            return null;
        }

        const segments = String(path).split('.').filter(Boolean);

        if (segments.length < 2) {
            return null;
        }

        const [pageKey, sectionKey, ...rest] = segments;
        let current = null;

        if (pageKey === 'footer') {
            current = snapshot.footer?.sections?.[sectionKey]?.content ?? null;
        } else {
            current = snapshot.sections?.[sectionKey]?.content ?? null;
        }

        for (const segment of rest) {
            if (current === null || current === undefined) {
                return null;
            }

            current = current[segment];
        }

        return current;
    };

    const renderProductCard = (product, authenticated) => {
        const title = product?.title ?? 'Product';
        const href = product?.url || (product?.slug ? `/products/${encodeURIComponent(product.slug)}` : '#');
        const image = resolveCmsAsset(product?.image);
        const sectionBadge = product?.section_badge || '';
        const categoryLabels = Array.isArray(product?.categories)
            ? product.categories
                .map((category) => category?.name ?? category?.title ?? category)
                .filter(Boolean)
            : [];
        const fallbackCategory = product?.category ? [product.category] : [];
        const visibleCategories = [...new Set([...categoryLabels, ...fallbackCategory].map((category) => String(category).trim()).filter(Boolean))];
        const badge = product?.badge || product?.badge_text || '';
        const salePrice = normalizeMoney(product?.price ?? 0);
        const originalPrice = normalizeMoney(product?.mrp ?? salePrice);
        const hasSale = originalPrice > salePrice;
        const discount = hasSale && originalPrice > 0 ? Math.round(((originalPrice - salePrice) / originalPrice) * 100) : null;
        const stock = Number(product?.stock ?? 1);
        const stockLabel = stock > 0 ? 'In stock' : 'Out of stock';
        const reviewCount = Number(product?.approved_reviews_count ?? 0);
        const averageRating = Number(product?.approved_reviews_average_rating);
        const hasReviewRating = Number.isFinite(averageRating) && reviewCount > 0;
        const fallbackLetter = title.trim().charAt(0).toUpperCase() || 'A';
        const topBadge = sectionBadge || badge || (discount ? `${discount}% off` : '');
        const productVariants = Array.isArray(product?.variants) ? product.variants : [];
        const firstVariant = productVariants.find((variant) => Number(variant?.is_active ?? 1) && Number(variant?.stock_quantity ?? 0) > 0)
            || productVariants[0]
            || null;
        const variantId = firstVariant?.id ?? '';
        const cartButton = `
            <form action="${escapeHtml(cartStoreUrl)}" method="POST" class="w-100">
                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                <input type="hidden" name="product_id" value="${escapeHtml(product?.id ?? '')}">
                <input type="hidden" name="variant_id" value="${escapeHtml(variantId)}">
                <input type="hidden" name="quantity" value="1">
                <button class="btn btn-brand btn-sm rounded-pill px-3 w-100" type="submit" ${stock < 1 ? 'disabled aria-disabled="true"' : ''}>
                    ${stock < 1 ? 'Out of stock' : 'Add to cart'}
                </button>
            </form>
        `;

        return `
            <div class="col-6 col-md-4 col-xl-3">
                <article class="product-card catalog-product-card h-100">
                    <a href="${escapeHtml(href)}" class="product-card-link" aria-label="View ${escapeHtml(title)}">
                        <div class="product-media catalog-product-media">
                            ${topBadge ? `<span class="badge product-badge">${escapeHtml(topBadge)}</span>` : ''}
                            <span class="badge stock-badge ${stock > 0 ? 'in-stock' : 'out-stock'}">${escapeHtml(stockLabel)}</span>
                            ${image ? `<img src="${escapeHtml(image)}" alt="${escapeHtml(title)} product image" onerror="this.closest('.product-media').classList.add('is-broken');this.remove();">` : ''}
                            <div class="product-image-fallback"><span>${escapeHtml(fallbackLetter)}</span></div>
                        </div>
                    </a>
                    <div class="product-card-body">
                        <h3 class="product-title mb-1">
                            <a href="${escapeHtml(href)}" class="product-title-link product-card-title">${escapeHtml(title)}</a>
                        </h3>
                        ${visibleCategories.length ? `
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                ${visibleCategories.slice(0, 2).map((category) => `<span class="badge rounded-pill border text-uppercase fw-normal text-dark bg-white">${escapeHtml(category)}</span>`).join('')}
                                ${visibleCategories.length > 2 ? `<span class="badge rounded-pill border text-uppercase fw-normal text-dark bg-white">+${visibleCategories.length - 2}</span>` : ''}
                            </div>
                        ` : ''}
                        ${hasReviewRating ? `
                            <div class="product-rating mb-1" aria-label="Average rating ${averageRating.toFixed(1)} out of 5 from ${reviewCount} reviews">
                                <span class="product-rating-score">${averageRating.toFixed(1)}</span>
                                <span class="product-rating-stars" aria-hidden="true">
                                    ${Array.from({ length: 5 }, (_, index) => `<span class="${index < Math.round(averageRating) ? 'is-filled' : ''}">★</span>`).join('')}
                                </span>
                                <span class="product-rating-count">(${reviewCount})</span>
                            </div>
                        ` : `
                            <div class="product-rating mb-1" aria-label="No reviews yet">
                                <span class="product-rating-count">No reviews yet</span>
                            </div>
                        `}
                        <div class="product-price-row mb-2">
                            <span class="price">₹${Number.isFinite(salePrice) ? salePrice.toLocaleString('en-IN') : '0'}</span>
                            ${hasSale ? `<span class="strike">₹${originalPrice.toLocaleString('en-IN')}</span>` : ''}
                            ${discount ? `<span class="discount-pill">-${discount}%</span>` : ''}
                        </div>
                        <div class="product-card-actions">${cartButton}</div>
                    </div>
                </article>
            </div>
        `;
    };

    const renderCmsList = (items, type, authenticated) => {
        const list = Array.isArray(items) ? items : [];

        if (type === 'badges') {
            return list.map((item) => `<span class="pill bg-transparent text-white border border-light-subtle">${escapeHtml(item)}</span>`).join('');
        }

        if (type === 'links') {
            return list.map((item) => {
                const label = item?.label ?? item?.title ?? item?.value ?? '';
                const link = item?.link ?? item?.url ?? '#';
                return `<li><a href="${escapeHtml(link)}">${escapeHtml(label)}</a></li>`;
            }).join('');
        }

        if (type === 'stats') {
            return list.map((item) => `
                <div class="col-sm-4">
                    <strong class="d-block fs-3">${escapeHtml(item?.number ?? '')}</strong>
                    <span class="small text-white-50">${escapeHtml(item?.label ?? '')}</span>
                </div>
            `).join('');
        }

        if (type === 'hero-ctas') {
            return list.map((item, index) => `
                <a class="btn ${index === 0 ? 'btn-light' : 'btn-ghost'} px-3 px-xl-4" href="${escapeHtml(item?.link ?? '#')}">
                    ${escapeHtml(item?.label ?? 'Shop Now')}
                </a>
            `).join('');
        }

        if (type === 'hero-image-cards') {
            return list.slice(0, 3).map((item, index) => `
                <a class="hero-shopping-card" href="${escapeHtml(item?.link ?? '#')}" aria-label="${escapeHtml(item?.label ?? item?.title ?? 'Shop collection')}">
                    <img
                        src="${escapeHtml(resolveCmsAsset(item?.image))}"
                        alt="${escapeHtml(item?.alt ?? item?.title ?? 'Aaranya collection')}"
                        loading="${index === 0 ? 'eager' : 'lazy'}"
                    >
                    <span class="hero-card-label">${escapeHtml(item?.label ?? 'Shop')}</span>
                    <strong>${escapeHtml(item?.title ?? 'Explore collection')}</strong>
                </a>
            `).join('');
        }

        if (type === 'perks') {
            return list.map((item, index) => `
                <div class="d-flex align-items-start gap-3">
                    <span class="pill flex-shrink-0">${String(index + 1).padStart(2, '0')}</span>
                    <p class="mb-0">${escapeHtml(item)}</p>
                </div>
            `).join('');
        }

        if (type === 'pdp-perks') {
            return list.map((item) => `<li>${escapeHtml(item)}</li>`).join('');
        }

        if (type === 'collection-cards') {
            return list.map((item) => `
                <div class="col-md-4">
                    <article class="soft-card h-100 overflow-hidden">
                        <div class="ratio ratio-4x5">
                            <img src="${escapeHtml(resolveCmsAsset(item?.image))}" alt="${escapeHtml(item?.alt ?? '')}" class="w-100 h-100 object-fit-cover">
                        </div>
                        <div class="p-3">
                            <h3 class="h4 mb-2">${escapeHtml(item?.title ?? '')}</h3>
                            <p class="meta-note mb-0">${escapeHtml(item?.copy ?? '')}</p>
                        </div>
                    </article>
                </div>
            `).join('');
        }

        if (type === 'pdp-highlights') {
            return list.map((item) => `
                <div class="product-highlight-row">
                    <span class="product-highlight-label">${escapeHtml(item?.label ?? '')}</span>
                    <span class="product-highlight-value">${escapeHtml(item?.value ?? '')}</span>
                </div>
            `).join('');
        }

        if (type === 'pdp-accordions') {
            return list.map((item, index) => {
                const title = escapeHtml(item?.title ?? `Section ${index + 1}`);
                const content = escapeHtml(item?.content ?? '');
                const accordionKey = `section-${index}`;

                return `
                    <article class="product-accordion-card soft-card mb-3">
                        <button
                            class="product-accordion-toggle"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#product-accordion-${accordionKey}"
                            aria-expanded="${index === 0 ? 'true' : 'false'}"
                            aria-controls="product-accordion-${accordionKey}"
                        >
                            <span>${title}</span>
                            <span class="product-accordion-chevron">⌄</span>
                        </button>
                        <div id="product-accordion-${accordionKey}" class="collapse ${index === 0 ? 'show' : ''}" data-bs-parent=".product-accordion-stack">
                            <div class="product-accordion-body">
                                <p class="mb-0">${content}</p>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        }

        if (type === 'reviews') {
            return list.map((item) => `
                <div class="col-md-4">
                    <article class="testimonial-card p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="${escapeHtml(resolveCmsAsset(item?.image))}" alt="${escapeHtml(item?.name ?? '')} profile photo" class="testimonial-avatar">
                            <div>
                                <strong class="d-block">${escapeHtml(item?.name ?? '')}</strong>
                                <span class="small text-secondary">${escapeHtml(item?.role ?? '')}</span>
                            </div>
                        </div>
                        <p class="mb-0">"${escapeHtml(item?.quote ?? '')}"</p>
                    </article>
                </div>
            `).join('');
        }

        if (type === 'product-cards') {
            return list.map((item) => renderProductCard(item, authenticated)).join('');
        }

        return '';
    };

    const applyCmsSnapshot = (snapshot) => {
        if (!snapshot) {
            return;
        }

        document.querySelectorAll('[data-cms-path]').forEach((element) => {
            const path = element.dataset.cmsPath;
            const value = readCmsPath(snapshot, path);

            if (value === null || value === undefined) {
                return;
            }

            if (element.matches('input, textarea, select')) {
                element.value = value;
                return;
            }

            element.textContent = value;
        });

        document.querySelectorAll('[data-cms-href]').forEach((element) => {
            const path = element.dataset.cmsHref;
            const value = readCmsPath(snapshot, path);

            if (!value) {
                return;
            }

            element.setAttribute('href', value);
        });

        document.querySelectorAll('[data-cms-src]').forEach((element) => {
            const path = element.dataset.cmsSrc;
            const value = readCmsPath(snapshot, path);
            const src = resolveCmsAsset(value);

            if (!src) {
                return;
            }

            element.setAttribute('src', src);
        });

        const authenticated = document.body.dataset.userAuthenticated === '1';

        document.querySelectorAll('[data-cms-list]').forEach((element) => {
            const path = element.dataset.cmsList;
            const type = element.dataset.cmsListType || 'items';
            const value = readCmsPath(snapshot, path);
            const items = Array.isArray(value) ? value : [];
            const markup = renderCmsList(items, type, authenticated);

            if (markup) {
                element.innerHTML = markup;
            }
        });
    };

    const bindAdminCmsSaveForms = () => {
        document.querySelectorAll('[data-cms-save-form]').forEach((form) => {
            if (form.dataset.bound === '1') {
                return;
            }

            form.dataset.bound = '1';

            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const submitButton = form.querySelector('[type="submit"]');
                const originalText = submitButton ? submitButton.textContent : '';

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.textContent = 'Saving...';
                }

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const message = payload.message || 'Please fix the highlighted fields and try again.';
                        if (payload.redirect_url) {
                            window.location.href = payload.redirect_url;
                            return;
                        }

                        showAdminAlert(message, 'error');
                        return;
                    }

                    if (payload.page_key) {
                        try {
                            window.localStorage.setItem('aaranya-cms-live-update', JSON.stringify({
                                pageKey: payload.page_key,
                                pageUpdatedAt: payload.page_updated_at || payload.saved_at || new Date().toISOString(),
                                nonce: Date.now(),
                            }));
                        } catch (storageError) {
                            // Ignore environments where storage is unavailable.
                        }
                    }

                    if (payload.redirect_url) {
                        window.location.href = payload.redirect_url;
                        return;
                    }

                    syncCmsAdminFormState(form, payload.section || {});
                    showAdminAlert(payload.message || 'Saved successfully.', 'success');
                } catch (error) {
                    showAdminAlert('Saving failed. Please try again.', 'error');
                } finally {
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.textContent = originalText;
                    }
                }
            });
        });
    };

    const syncCmsAdminFormState = (form, section) => {
        const imageFields = [
            {
                file: '[data-cms-image-file]',
                url: '[data-cms-image-url]',
                current: '[data-cms-current-value]',
                remove: '[data-cms-remove-flag]',
                previewWrap: '[data-cms-url-preview-wrap]',
                previewImg: '[data-cms-url-preview]',
                uploadWrap: '[data-cms-upload-preview-wrap]',
                uploadImg: '[data-cms-upload-preview]',
                savedKey: 'image_url',
            },
            {
                file: '[data-cms-image-file]',
                url: '[data-cms-image-url]',
                current: '[data-cms-current-value]',
                remove: '[data-cms-remove-flag]',
                previewWrap: '[data-cms-url-preview-wrap]',
                previewImg: '[data-cms-url-preview]',
                uploadWrap: '[data-cms-upload-preview-wrap]',
                uploadImg: '[data-cms-upload-preview]',
                savedKey: 'background_image_url',
            },
        ];

        const inputNameToPath = (name) => String(name || '')
            .replace(/\]/g, '')
            .replace(/\[/g, '.')
            .split('.')
            .filter(Boolean);

        const readSectionValue = (path) => {
            let current = section;

            for (const segment of path) {
                if (current === null || current === undefined) {
                    return '';
                }

                current = current[segment];
            }

            return typeof current === 'string' ? current : '';
        };

        form.querySelectorAll('[data-cms-image-field]').forEach((field) => {
            const currentInput = field.querySelector('[data-cms-current-value]');
            const removeInput = field.querySelector('[data-cms-remove-flag]');
            const urlInput = field.querySelector('[data-cms-image-url]');
            const fileInput = field.querySelector('[data-cms-image-file]');
            const urlPreviewWrap = field.querySelector('[data-cms-url-preview-wrap]');
            const urlPreview = field.querySelector('[data-cms-url-preview]');
            const uploadPreviewWrap = field.querySelector('[data-cms-upload-preview-wrap]');
            const uploadPreview = field.querySelector('[data-cms-upload-preview]');

            const savedValue = readSectionValue(inputNameToPath(field.querySelector('[data-cms-image-url]')?.name));
            const currentValue = typeof savedValue === 'string' ? savedValue : '';

            if (currentInput) {
                currentInput.value = currentValue;
            }

            if (removeInput) {
                removeInput.value = '0';
            }

            if (fileInput) {
                fileInput.value = '';
            }

            if (urlInput) {
                const isExternal = currentValue.startsWith('http://') || currentValue.startsWith('https://');
                urlInput.value = isExternal ? currentValue : '';
            }

            const urlValue = urlInput?.value?.trim() || '';
            const uploadValue = currentValue && !currentValue.startsWith('http://') && !currentValue.startsWith('https://') && !currentValue.startsWith('data:image')
                ? resolveCmsAsset(currentValue)
                : '';

            if (urlPreviewWrap && urlPreview) {
                if (urlValue) {
                    urlPreview.src = urlValue;
                    urlPreviewWrap.hidden = false;
                } else {
                    urlPreview.removeAttribute('src');
                    urlPreviewWrap.hidden = true;
                }
            }

            if (uploadPreviewWrap && uploadPreview) {
                if (uploadValue) {
                    uploadPreview.src = uploadValue;
                    uploadPreviewWrap.hidden = false;
                } else {
                    uploadPreview.removeAttribute('src');
                    uploadPreviewWrap.hidden = true;
                }
            }
        });
    };

    const showAdminAlert = (message, type = 'success') => {
        const region = document.querySelector('[data-admin-flash-region]') || document.querySelector('.admin-content');

        if (!region) {
            return;
        }

        const alert = document.createElement('div');
        alert.className = type === 'success' ? 'admin-success-alert' : 'admin-error-alert';
        if (type === 'success') {
            alert.setAttribute('data-admin-success-alert', '');
            alert.setAttribute('role', 'status');
            alert.setAttribute('aria-live', 'polite');
            alert.innerHTML = `
                <span class="admin-success-alert-message">${escapeHtml(message)}</span>
                <button type="button" class="admin-success-alert-close" data-admin-success-alert-close aria-label="Dismiss success message">×</button>
            `;
        } else {
            alert.innerHTML = escapeHtml(message);
        }

        region.prepend(alert);
        bindAdminSuccessAlerts(alert.parentElement || document);
    };

    const bindCmsLivePolling = () => {
        const pageKey = document.body.dataset.cmsPageKey || '';

        if (!pageKey) {
            return;
        }

        const storageKey = 'aaranya-cms-live-update';
        let lastUpdatedAt = document.body.dataset.cmsPageUpdatedAt || '';
        let hasAppliedOnce = false;

        const poll = async () => {
            try {
                const url = new URL('/cms/live-content', window.location.origin);
                url.searchParams.set('page', pageKey);

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                    },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    return;
                }

                const snapshot = await response.json();
                const updatedAt = snapshot.updated_at || '';

                if (!hasAppliedOnce || updatedAt !== lastUpdatedAt) {
                    applyCmsSnapshot(snapshot);
                    lastUpdatedAt = updatedAt;
                    hasAppliedOnce = true;
                }
            } catch (error) {
                // Ignore transient connectivity issues.
            }
        };

        const handleExternalRefresh = (event) => {
            if (event.key !== storageKey || !event.newValue) {
                return;
            }

            try {
                const payload = JSON.parse(event.newValue);

                if (payload?.pageKey) {
                    poll();
                }
            } catch (error) {
                poll();
            }
        };

        poll();
        window.setInterval(poll, 4000);
        window.addEventListener('storage', handleExternalRefresh);
    };

    const bindLanguageSettingsPreview = () => {
        document.querySelectorAll('[data-language-settings-page]').forEach((page) => {
            if (page.dataset.languageSettingsBound === '1') {
                return;
            }

            const noticesRaw = page.getAttribute('data-language-notices');
            const buttonsRaw = page.getAttribute('data-language-buttons');
            const heading = page.querySelector('[data-language-notice-heading]');
            const text = page.querySelector('[data-language-notice-text]');
            const cancelButton = page.querySelector('[data-language-cancel-button]');
            const saveButton = page.querySelector('[data-language-save-button]');

            if (!noticesRaw || !buttonsRaw || !heading || !text || !cancelButton || !saveButton) {
                return;
            }

            let notices;
            let buttons;

            try {
                notices = JSON.parse(noticesRaw);
                buttons = JSON.parse(buttonsRaw);
            } catch (error) {
                return;
            }

            const syncNotice = (languageCode) => {
                const notice = notices?.[languageCode] || notices?.EN;

                if (!notice) {
                    return;
                }

                heading.textContent = notice.heading;
                text.textContent = notice.text;
            };

            const syncButtons = (languageCode) => {
                const labels = buttons?.[languageCode] || buttons?.EN;

                if (!labels) {
                    return;
                }

                cancelButton.textContent = labels.cancel;
                saveButton.textContent = labels.save;
            };

            page.dataset.languageSettingsBound = '1';

            const selectedInput = page.querySelector('input[name="language"]:checked');

            if (selectedInput) {
                syncNotice(selectedInput.value);
                syncButtons(selectedInput.value);
            }

            page.querySelectorAll('input[name="language"]').forEach((input) => {
                input.addEventListener('change', () => {
                    if (input.checked) {
                        syncNotice(input.value);
                        syncButtons(input.value);
                    }
                });
            });
        });
    };

    const bindLanguageQuickForms = () => {
        document.querySelectorAll('[data-language-quick-form]').forEach((form) => {
            if (form.dataset.bound === '1') {
                return;
            }

            form.dataset.bound = '1';

            form.querySelectorAll('input[type="radio"][name="language"]').forEach((input) => {
                input.addEventListener('change', () => {
                    if (input.checked) {
                        form.submit();
                    }
                });
            });
        });
    };

    const bindLanguageSelectors = () => {
        const selectors = Array.from(document.querySelectorAll('[data-language-selector]'));

        if (!selectors.length) {
            return;
        }

        const closeSelector = (selector) => {
            selector.classList.remove('is-open');
            selector.querySelector('.navbar-language-trigger')?.setAttribute('aria-expanded', 'false');
        };

        const closeAll = (except = null) => {
            selectors.forEach((selector) => {
                if (selector !== except) {
                    closeSelector(selector);
                }
            });
        };

        const closeBootstrapDropdowns = () => {
            document.querySelectorAll('.navbar-premium .dropdown-toggle.show').forEach((toggle) => {
                window.bootstrap?.Dropdown?.getInstance(toggle)?.hide();
            });
        };

        selectors.forEach((selector) => {
            if (selector.dataset.languageSelectorBound === '1') {
                return;
            }

            selector.dataset.languageSelectorBound = '1';

            const trigger = selector.querySelector('.navbar-language-trigger');
            const menu = selector.querySelector('.navbar-language-menu');

            if (!trigger || !menu) {
                return;
            }

            trigger.setAttribute('aria-haspopup', 'true');
            trigger.setAttribute('aria-expanded', 'false');

            const open = () => {
                closeAll(selector);
                closeBootstrapDropdowns();
                document.querySelectorAll('[data-mega-menu]').forEach((menu) => {
                    menu.open = false;
                    menu.dataset.open = 'false';
                });
                selector.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            };

            const close = () => closeSelector(selector);

            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                selector.classList.contains('is-open') ? close() : open();
            });

            selector.addEventListener('pointerenter', () => {
                if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                    open();
                }
            });

            selector.addEventListener('pointerleave', () => {
                close();
            });

            selector.querySelectorAll('input[type="radio"][name="language"]').forEach((input) => {
                input.addEventListener('change', () => {
                    if (input.checked) {
                        close();
                    }
                });
            });

            menu.addEventListener('click', (event) => {
                const settingsLink = event.target.closest('.navbar-language-settings-link');

                if (settingsLink) {
                    close();
                }
            });
        });

        document.addEventListener('pointerdown', (event) => {
            if (event.target.closest('[data-language-selector]')) {
                return;
            }

            closeAll();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeAll();
            }
        });
    };

    const bindNewsletterCampaignConfirm = () => {
        const modal = document.querySelector('[data-newsletter-campaign-confirm]');

        if (!modal || modal.dataset.bound === '1') {
            return;
        }

        const card = modal.querySelector('.admin-campaign-confirm-card');
        const count = modal.querySelector('[data-newsletter-campaign-confirm-count]');
        const submitButton = modal.querySelector('[data-newsletter-campaign-confirm-submit]');
        let pendingForm = null;
        let pendingSubmitter = null;
        let lastFocused = null;

        const closeModal = () => {
            modal.hidden = true;
            document.body.classList.remove('admin-modal-open');
            pendingForm = null;
            pendingSubmitter = null;

            if (lastFocused) {
                lastFocused.focus({ preventScroll: true });
                lastFocused = null;
            }
        };

        const openModal = (form, submitter) => {
            pendingForm = form;
            pendingSubmitter = submitter;
            lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;

            const subscriberCount = submitter?.dataset.activeSubscriberCount || '';

            if (count) {
                if (subscriberCount !== '') {
                    count.textContent = `Active subscribers: ${subscriberCount}`;
                    count.hidden = false;
                } else {
                    count.hidden = true;
                }
            }

            modal.hidden = false;
            document.body.classList.add('admin-modal-open');
            card?.focus({ preventScroll: true });
        };

        document.addEventListener('submit', (event) => {
            const form = event.target;

            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            const submitter = event.submitter;

            if (!submitter?.matches?.('[data-newsletter-campaign-send-trigger]')) {
                return;
            }

            if (form.dataset.newsletterCampaignConfirmed === '1') {
                submitter.disabled = true;
                submitter.textContent = 'Sending...';
                return;
            }

            event.preventDefault();
            openModal(form, submitter);
        });

        modal.querySelectorAll('[data-newsletter-campaign-confirm-close]').forEach((button) => {
            button.addEventListener('click', closeModal);
        });

        submitButton?.addEventListener('click', () => {
            if (!pendingForm || !pendingSubmitter) {
                closeModal();
                return;
            }

            submitButton.disabled = true;
            submitButton.textContent = 'Sending...';
            pendingForm.dataset.newsletterCampaignConfirmed = '1';
            modal.hidden = true;

            if (pendingForm.requestSubmit) {
                pendingForm.requestSubmit(pendingSubmitter);
                return;
            }

            pendingForm.submit();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });

        modal.dataset.bound = '1';
    };

    const bindNewsletterCampaignDeleteConfirm = () => {
        const modal = document.querySelector('[data-newsletter-campaign-delete-confirm]');

        if (!modal || modal.dataset.bound === '1') {
            return;
        }

        const card = modal.querySelector('.admin-campaign-confirm-card');
        const form = modal.querySelector('[data-newsletter-campaign-delete-form]');
        const subject = modal.querySelector('[data-newsletter-campaign-delete-subject]');
        const submitButton = modal.querySelector('.admin-campaign-delete-submit');
        let lastFocused = null;

        const closeModal = () => {
            modal.hidden = true;
            document.body.classList.remove('admin-modal-open');

            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = 'Delete Campaign';
            }

            if (lastFocused) {
                lastFocused.focus({ preventScroll: true });
                lastFocused = null;
            }
        };

        const openModal = (trigger) => {
            if (!form) {
                return;
            }

            const deleteUrl = trigger.dataset.deleteUrl || '';

            if (!deleteUrl) {
                return;
            }

            form.action = deleteUrl;
            lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;

            if (subject) {
                const campaignSubject = trigger.dataset.campaignSubject || '';

                if (campaignSubject) {
                    subject.textContent = campaignSubject;
                    subject.hidden = false;
                } else {
                    subject.hidden = true;
                }
            }

            modal.hidden = false;
            document.body.classList.add('admin-modal-open');
            card?.focus({ preventScroll: true });
        };

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-newsletter-campaign-delete-trigger]');

            if (!trigger) {
                return;
            }

            event.preventDefault();
            openModal(trigger);
        });

        modal.querySelectorAll('[data-newsletter-campaign-delete-close]').forEach((button) => {
            button.addEventListener('click', closeModal);
        });

        form?.addEventListener('submit', () => {
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Deleting...';
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });

        modal.dataset.bound = '1';
    };

    const bindMegaMenus = () => {
        const items = Array.from(document.querySelectorAll('[data-mega-menu]'));

        if (!items.length) {
            return;
        }

        const desktopHoverQuery = window.matchMedia('(min-width: 992px) and (hover: hover) and (pointer: fine)');
        let activeMenu = null;
        const closeMenu = (menu) => {
            if (!menu) {
                return;
            }

            menu.open = false;
            menu.dataset.open = 'false';

            if (activeMenu === menu) {
                activeMenu = null;
            }
        };

        const openMenu = (menu) => {
            if (!menu) {
                return;
            }

            document.querySelectorAll('[data-language-selector]').forEach((selector) => {
                selector.classList.remove('is-open');
                selector.querySelector('.navbar-language-trigger')?.setAttribute('aria-expanded', 'false');
            });

            document.querySelectorAll('.navbar-premium .dropdown-toggle.show').forEach((toggle) => {
                window.bootstrap?.Dropdown?.getInstance(toggle)?.hide();
            });

            items.forEach((item) => {
                if (item !== menu) {
                    item.open = false;
                    item.dataset.open = 'false';
                }
            });

            menu.open = true;
            menu.dataset.open = 'true';
            activeMenu = menu;
        };

        const resetMobileState = () => {
            activeMenu = null;

            items.forEach((menu) => {
                menu.dataset.open = 'false';
                menu.open = false;
            });
        };

        items.forEach((menu) => {
            const summary = menu.querySelector(':scope > summary');

            if (!summary) {
                return;
            }

            summary.addEventListener('pointerenter', () => {
                if (!desktopHoverQuery.matches) {
                    return;
                }

                openMenu(menu);
            });

            menu.addEventListener('pointerenter', () => {
                if (!desktopHoverQuery.matches) {
                    return;
                }

                openMenu(menu);
            });

            menu.addEventListener('pointerleave', () => {
                if (!desktopHoverQuery.matches) {
                    return;
                }

                closeMenu(menu);
            });

            summary.addEventListener('click', (event) => {
                if (!desktopHoverQuery.matches) {
                    return;
                }

                event.preventDefault();
                openMenu(menu);
            });

            summary.addEventListener('keydown', (event) => {
                if (!desktopHoverQuery.matches) {
                    return;
                }

                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openMenu(menu);
                }
            });
        });

        document.addEventListener('pointerdown', (event) => {
            if (!desktopHoverQuery.matches) {
                return;
            }

            if (event.target.closest('[data-mega-menu]')) {
                return;
            }

            items.forEach(closeMenu);
        });

        desktopHoverQuery.addEventListener('change', (event) => {
            if (!event.matches) {
                resetMobileState();
                return;
            }

            items.forEach((menu) => {
                menu.open = false;
                menu.dataset.open = 'false';
            });
            activeMenu = null;
        });

        document.addEventListener('show.bs.dropdown', (event) => {
            if (!event.target.closest('.navbar-premium')) {
                return;
            }

            items.forEach(closeMenu);
            document.querySelectorAll('[data-language-selector]').forEach((selector) => {
                selector.classList.remove('is-open');
                selector.querySelector('.navbar-language-trigger')?.setAttribute('aria-expanded', 'false');
            });
        });
    };

    const bindCouponCopyCards = () => {
        document.querySelectorAll('[data-coupon-copy-card]').forEach((card) => {
            if (card.dataset.bound === '1') {
                return;
            }

            card.dataset.bound = '1';
            const code = (card.dataset.couponCode || '').trim();

            if (!code) {
                return;
            }

            const showToast = (message) => {
                let toast = document.querySelector('[data-coupon-toast]');

                if (!toast) {
                    toast = document.createElement('div');
                    toast.dataset.couponToast = '1';
                    toast.className = 'coupon-copy-toast';
                    document.body.appendChild(toast);
                }

                toast.textContent = message;
                toast.classList.add('is-visible');
                window.clearTimeout(Number(toast.dataset.timer || 0));
                toast.dataset.timer = String(window.setTimeout(() => {
                    toast.classList.remove('is-visible');
                }, 2600));
            };

            const rememberCoupon = async () => {
                try {
                    const response = await fetch('/coupons/remember', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({ coupon_code: code }),
                    });

                    if (!response.ok) {
                        return null;
                    }

                    return await response.json();
                } catch (error) {
                    return null;
                }
            };

            const copyCode = async () => {
                try {
                    if (navigator.clipboard?.writeText) {
                        await navigator.clipboard.writeText(code);
                    } else {
                        const input = document.createElement('input');
                        input.value = code;
                        input.setAttribute('readonly', 'readonly');
                        input.style.position = 'fixed';
                        input.style.opacity = '0';
                        document.body.appendChild(input);
                        input.select();
                        document.execCommand('copy');
                        input.remove();
                    }

                    return true;
                } catch (error) {
                    return false;
                }
            };

            const cartCount = () => {
                const badge = document.querySelector('.cart-count-badge');
                const count = Number.parseInt((badge?.textContent || '0').replace(/\D/g, ''), 10);

                return Number.isFinite(count) ? count : 0;
            };

            const redirectTo = (url) => {
                if (!url) {
                    return;
                }

                window.setTimeout(() => {
                    window.location.href = url;
                }, 520);
            };

            const handleCouponClick = async () => {
                if (card.dataset.pending === '1') {
                    return;
                }

                card.dataset.pending = '1';
                sessionStorage.setItem('aaranya_coupon_code', code);

                await copyCode();
                const remembered = await rememberCoupon();
                const hasCart = remembered?.has_cart ?? cartCount() > 0;
                const message = remembered?.message || (hasCart
                    ? `Coupon ${code} applied. Redirecting to checkout.`
                    : 'Coupon copied. Add products to use it at checkout.');
                const shoppingUrl = card.dataset.couponShoppingUrl || remembered?.shopping_url || `/offers?coupon=${encodeURIComponent(code)}`;
                const redirectUrl = hasCart
                    ? remembered?.checkout_url || remembered?.cart_url || '/checkout'
                    : shoppingUrl;

                showToast(message);
                redirectTo(redirectUrl);
            };

            card.addEventListener('click', handleCouponClick);
            card.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    handleCouponClick();
                }
            });
        });
    };

    const bindCheckoutCouponControls = () => {
        const couponBox = document.querySelector('[data-checkout-coupons]');

        if (!couponBox || couponBox.dataset.bound === '1') {
            return;
        }

        const input = couponBox.querySelector('[data-checkout-coupon-input]');
        const applyForm = document.getElementById('checkout-coupon-apply-form');
        const applyValue = document.getElementById('checkout-coupon-apply-value');
        const removeForm = document.getElementById('checkout-coupon-remove-form');

        if (!input || !applyForm || !applyValue) {
            return;
        }

        couponBox.dataset.bound = '1';

        const submitCoupon = (code) => {
            const cleanCode = String(code || '').trim();

            if (!cleanCode) {
                input.focus();
                return;
            }

            input.value = cleanCode;
            applyValue.value = cleanCode;
            applyForm.requestSubmit ? applyForm.requestSubmit() : applyForm.submit();
        };

        couponBox.querySelector('[data-checkout-coupon-apply]')?.addEventListener('click', () => {
            submitCoupon(input.value);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                submitCoupon(input.value);
            }
        });

        couponBox.querySelectorAll('[data-checkout-coupon-code]').forEach((button) => {
            button.addEventListener('click', () => {
                submitCoupon(button.dataset.checkoutCouponCode);
            });
        });

        couponBox.querySelector('[data-checkout-coupon-remove]')?.addEventListener('click', () => {
            removeForm?.requestSubmit ? removeForm.requestSubmit() : removeForm?.submit();
        });
    };

    const bindPremiumStorefrontEffects = () => {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const navbar = document.querySelector('.navbar-premium');

        if (navbar) {
            const syncNavbarDepth = () => {
                navbar.classList.toggle('is-scrolled', window.scrollY > 8);
            };

            syncNavbarDepth();
            window.addEventListener('scroll', syncNavbarDepth, { passive: true });
        }

        const revealSelector = [
            '.hero-shell',
            '.category-hero',
            '.coupon-offer-strip',
            '.soft-card',
            '.product-card',
            '.filter-panel',
            '.wishlist-item-card',
            '.account-card',
            '.account-order-card',
            '.account-stat-card',
            '.track-order-card',
            '.cart-item-card',
            '.checkout-address-card',
            '.checkout-payment-option',
            '.review-card',
            '.review-row',
            '.footer-shell',
            '.error-card',
        ].join(',');

        const revealItems = Array.from(document.querySelectorAll(revealSelector));

        revealItems.forEach((item, index) => {
            item.classList.add('premium-reveal');
            item.style.setProperty('--reveal-delay', `${Math.min(index % 8, 7) * 55}ms`);
        });

        if (reducedMotion || !('IntersectionObserver' in window)) {
            revealItems.forEach((item) => item.classList.add('is-visible'));
        } else {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }

                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

            revealItems.forEach((item) => observer.observe(item));
        }

        const tiltItems = Array.from(document.querySelectorAll([
            '.product-card',
            '.soft-card',
            '.account-card',
            '.account-order-card',
            '.cart-item-card',
            '.checkout-address-card',
            '.coupon-offer-strip',
            '.category-hero',
        ].join(',')));

        if (!reducedMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            tiltItems.forEach((item) => {
                if (item.dataset.premiumTiltBound === '1') {
                    return;
                }

                item.dataset.premiumTiltBound = '1';

                item.addEventListener('pointermove', (event) => {
                    const rect = item.getBoundingClientRect();
                    const x = (event.clientX - rect.left) / rect.width - 0.5;
                    const y = (event.clientY - rect.top) / rect.height - 0.5;

                    item.style.setProperty('--tilt-x', `${(-y * 3.6).toFixed(2)}deg`);
                    item.style.setProperty('--tilt-y', `${(x * 3.6).toFixed(2)}deg`);
                    item.style.setProperty('--glow-x', `${((x + 0.5) * 100).toFixed(1)}%`);
                    item.style.setProperty('--glow-y', `${((y + 0.5) * 100).toFixed(1)}%`);
                });

                item.addEventListener('pointerleave', () => {
                    item.style.removeProperty('--tilt-x');
                    item.style.removeProperty('--tilt-y');
                    item.style.removeProperty('--glow-x');
                    item.style.removeProperty('--glow-y');
                });
            });
        }

        document.addEventListener('click', (event) => {
            if (reducedMotion) {
                return;
            }

            const button = event.target.closest('.btn, .cart-stepper-btn, .product-qty-btn, .checkout-coupon-card button, .checkout-best-coupon button');

            if (!button || button.disabled) {
                return;
            }

            const rect = button.getBoundingClientRect();
            const ripple = document.createElement('span');
            const size = Math.max(rect.width, rect.height) * 1.35;

            ripple.className = 'btn-ripple';
            ripple.style.width = `${size}px`;
            ripple.style.height = `${size}px`;
            ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
            ripple.style.top = `${event.clientY - rect.top - size / 2}px`;

            button.appendChild(ripple);
            window.setTimeout(() => ripple.remove(), 620);
        });
    };

    const authModal = document.getElementById('authModal');

    if (authModal) {
        const openAuthModal = authModal.dataset.authOpen === '1';
        const authTab = authModal.dataset.authTab || 'login';

        authModal.addEventListener('shown.bs.modal', () => {
            const tabTrigger = authModal.querySelector(`[data-bs-target="#${authTab}-pane"]`);

            if (tabTrigger) {
                bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
            }
        });

        if (openAuthModal) {
            bootstrap.Modal.getOrCreateInstance(authModal).show();
        }

        bindPasswordToggles(authModal);
        authModal.addEventListener('shown.bs.tab', () => bindPasswordToggles(authModal));
        authModal.addEventListener('shown.bs.modal', () => bindPasswordToggles(authModal));
    }

    bindPasswordToggles(document);
    bindOrderCancelForms(document);
    bindCmsImagePreviews();
    bindCouponOfferImagePreview();
    bindCompanyImagePreviews();
    bindProductGalleryImagePreviews();
    bindProductDetailGalleries();
    bindProductVariantPickers();
    bindProductQuantitySteppers();
    bindProductVariantRepeaters();
    bindProductReviewToggles();
    bindReviewMediaPickers();
    bindReviewMediaModal();
    bindAdminSuccessAlerts();
    bindCartSuccessAlerts();
    bindOrderConfirmationModal();
    bindAdminCmsSaveForms();
    bindCmsLivePolling();
    bindLanguageSettingsPreview();
    bindLanguageQuickForms();
    bindLanguageSelectors();
    bindNewsletterCampaignConfirm();
    bindNewsletterCampaignDeleteConfirm();
    bindMegaMenus();
    bindCouponCopyCards();
    bindCheckoutCouponControls();
    bindPremiumStorefrontEffects();

    document.querySelectorAll('[data-cms-group]').forEach((group) => {
        if (group.dataset.bound === '1') {
            return;
        }

        const rowsContainer = group.querySelector('[data-cms-rows]');
        const template = group.querySelector('template[data-cms-template]');
        const addButton = group.querySelector('[data-cms-add-row]');

        if (!rowsContainer || !template || !addButton) {
            return;
        }

        group.dataset.bound = '1';

        const nextIndex = () => rowsContainer.querySelectorAll('[data-cms-row]').length;

        addButton.addEventListener('click', () => {
            const markup = template.innerHTML.replaceAll('__INDEX__', String(nextIndex()));
            const wrapper = document.createElement('div');
            wrapper.innerHTML = markup.trim();

            const row = wrapper.firstElementChild;

            if (row) {
                rowsContainer.appendChild(row);
                bindCmsImagePreviews(row);
            }
        });

        group.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-cms-remove-row]');

            if (!removeButton) {
                return;
            }

            const row = removeButton.closest('[data-cms-row]');

            if (row) {
                row.remove();
            }
        });
    });
});
