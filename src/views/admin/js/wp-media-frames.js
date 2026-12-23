export default {  
	// AttachmentControl: requires upload of new files and accepts multiple files
    attachmentControl: wp.customize.MediaControl.extend({

        /**
		 * Create a media modal select frame, and store it so the instance can be reused when needed.
		 */
		initFrame: function() {

			wp.media.view.settings.post = {
				id: parseInt(this.params.relatedPostId),
				wp_customize: 'off',
			}
			wp.media.model.settings.post.nonce = this.params.nonce;
			wp.media.model.settings.post.id = parseInt(this.params.relatedPostId);
			
			this.frame = wp.media({
				button: {
					text: this.params.button_labels.frame_button
				},
				states: [
					new wp.media.controller.Library({
						title: this.params.button_labels.frame_title,
						library: wp.media.query({
							uploadedTo: wp.media.view.settings.post.id,
							orderby: 'menuOrder',
							order: 'ASC',
							posts_per_page: -1,
							query: true
						}),
						autoSelect: true,
						sortable: true,
						filterable: false,
					})
				]
			}).open();

			this.frame.$el.addClass( 'tainacan-item-attachments-modal' );
			this.frame.$el['tainacan-document-id'] = this.params.document;
			this.frame.$el['tainacan-thumbnail-id'] = this.params.thumbnailId;

			wp.media.view.Attachment.Library = wp.media.view.Attachment.Library.extend({
                className: function() { 
					return 'attachment ' + 
						((this.controller.$el['tainacan-document-id'] && (this.model.get('id') == this.controller.$el['tainacan-document-id'])) ? 'tainacan-document-attachment ' : ' ') + 
						((this.controller.$el['tainacan-thumbnail-id'] && (this.model.get('id') == this.controller.$el['tainacan-thumbnail-id'])) ? 'tainacan-thumbnail-attachment ' : ' '); 
				}
            });

			this.frame.on( 'select', () => {
                 // Get the attachment from the modal frame.
                var attachments = this.frame.state().get( 'selection' ).toJSON();

				wp.media.view.settings.post.id = {
					id: this.params.relatedPostId
				}
					
                this.params.attachments = attachments;
				this.params.onSave(attachments);
			});
			this.frame.on( 'close', () => {
				if ( this.params.onClose ) this.params.onClose();
			});
		}
	}),	

	// CroppedImageControl, with presets for thumbnail dimensions
	thumbnailControl: wp.customize.CroppedImageControl.extend({

		initFrame: function() {

			var l10n = wp.media.view.l10n = typeof window._wpMediaViewsL10n === 'undefined' ? {} : window._wpMediaViewsL10n;

			const itemId = this.id === 'tainacan-item-thumbnail' ? Number(this.params.relatedPostId) : null;
			const library = wp.media.query(itemId ? {
				type: 'image',
				uploadedTo: itemId,
				tainacan_item_thumbnail: Number(this.params.getThumbnailId()) || 0
			} : { type: 'image' });

			// WordPress skips the upload queue for custom queries. Observe it before rendering.
			if (itemId && wp.Uploader)
				library.mirroring.observe(wp.Uploader.queue);

			// Same of WordPress wp.media.controller.CustomizeImageCropper, but without `wp_customize: on`
			var customImageCropper = wp.media.controller.Cropper.extend({

				doCrop: function( attachment ) {
					var cropDetails = attachment.get( 'cropDetails' ),
						control = this.get( 'control' ),
						ratio = cropDetails.width / cropDetails.height;
			
					// Use crop measurements when flexible in both directions.
					if ( control.params.flex_width && control.params.flex_height ) {
						cropDetails.dst_width  = cropDetails.width;
						cropDetails.dst_height = cropDetails.height;
			
					// Constrain flexible side based on image ratio and size of the fixed side.
					} else {
						cropDetails.dst_width  = control.params.flex_width  ? control.params.height * ratio : control.params.width;
						cropDetails.dst_height = control.params.flex_height ? control.params.width  / ratio : control.params.height;
					}
			
					return wp.ajax.post( itemId ? 'tainacan-crop-item-thumbnail' : 'crop-image', {
						item_id: itemId,
						wp_customize: 'off',
						nonce: attachment.get( 'nonces' ).edit,
						id: attachment.get( 'id' ),
						context: control.id,
						cropDetails: cropDetails
					});
				}
			});

			wp.media.view.settings.post = {
				id: itemId
			}
			if (itemId)
				wp.media.model.settings.post.id = itemId;

			this.params.flex_width = 1;
			this.params.flex_height = 1;
			this.params.width = 220;
			this.params.height = 220;

			const frame = wp.media({
				frame: 'select',
				button: {
					text: l10n.select,
					close: false
				},
				uploader: true,
				content: 'upload', // First view that is opened
				autoSelect: true,
				states: [
					new wp.media.controller.Library({
						title: this.params.button_labels.frame_title,
						library,
						multiple: false,
						autoSelect: true,
						date: false,
						priority: 20,
						suggestedWidth: this.params.width,
						suggestedHeight: this.params.height,
						uploadedTo: this.params.relatedPostId
					}),
					new customImageCropper({
						canSkipCrop: !!itemId,
						imgSelectOptions: this.calculateImageSelectOptions,
						control: this
					})
				]
			});

			if (itemId && frame.uploader) {
				// Pass the context only on new uploads. Picking a gallery photo must not change it.
				frame.uploader.options.uploader.params['post_data[post_type]'] = 'attachment';
				frame.uploader.options.uploader.params['post_data[context]'] = this.id;
			}
			this.frame = frame.open();

			this.frame.$el.addClass( 'tainacan-thumbnail-modal' );
			this.frame.on( 'select', this.onSelect, this );
			this.frame.on( 'cropped', this.onCropped, this );
			this.frame.on( 'skippedcrop', this.onSkippedCrop, this );
			this.frame.on( 'close', () => {
				if ( this.params.onClose ) this.params.onClose();
			});
		},
		// Called on both skippedcrop and cropped states
		setImageFromAttachment: function( attachment ) {
			wp.media.view.settings.post.id = this.params.relatedPostId;
			this.params.attachments = attachment;
			this.params.onSave(attachment);
		}

	}),

	// CroppedImageControl, with presets for header dimensions
	headerImageControl: wp.customize.CroppedImageControl.extend({
		
		initFrame: function() {

			var l10n = wp.media.view.l10n = typeof window._wpMediaViewsL10n === 'undefined' ? {} : window._wpMediaViewsL10n;
			
			// Same of WordPress wp.media.controller.CustomizeImageCropper, but without `wp_customize: on`
			var customImageCropper = wp.media.controller.Cropper.extend({

				doCrop: function( attachment ) {
					var cropDetails = attachment.get( 'cropDetails' ),
						control = this.get( 'control' ),
						ratio = cropDetails.width / cropDetails.height;
			
					// Use crop measurements when flexible in both directions.
					if ( control.params.flex_width && control.params.flex_height ) {
						cropDetails.dst_width  = cropDetails.width;
						cropDetails.dst_height = cropDetails.height;
			
					// Constrain flexible side based on image ratio and size of the fixed side.
					} else {
						cropDetails.dst_width  = control.params.flex_width  ? control.params.height * ratio : control.params.width;
						cropDetails.dst_height = control.params.flex_height ? control.params.width  / ratio : control.params.height;
					}
			
					return wp.ajax.post( 'crop-image', {
						wp_customize: 'off',
						nonce: attachment.get( 'nonces' ).edit,
						id: attachment.get( 'id' ),
						context: control.id,
						cropDetails: cropDetails
					});
				}
			});

			wp.media.view.settings.post = {
                id: null
			}
			
			if (tainacan_plugin.custom_header_support[0] != undefined) {
				this.params.flex_width = tainacan_plugin.custom_header_support[0].flex_width ? 1 : 0;
				this.params.flex_height = tainacan_plugin.custom_header_support[0].flex_height ? 1 : 0;
				this.params.width = tainacan_plugin.custom_header_support[0].width;
				this.params.height = tainacan_plugin.custom_header_support[0].height;
			} else {
				this.params.flex_width = true;
				this.params.flex_height = true;
				this.params.width = 2000;
				this.params.height = 625;
			}

			this.frame = wp.media({
				frame: 'select',
				button: {
					text: l10n.select,
					close: false
				},
				library: wp.media.query({ 
					type: 'image',
					uploadedTo: null
				}),
				uploader: true,
				content: 'upload', // First view that is opened
				states: [
					new wp.media.controller.Library({
						title: this.params.button_labels.frame_title,
						library: wp.media.query({ 
							type: 'image',
							uploadedTo: null
						}),
						multiple: false,
						date: false,
						priority: 20,
						suggestedWidth: this.params.width,
						suggestedHeight: this.params.height
					}),
					new customImageCropper({
						imgSelectOptions: this.calculateImageSelectOptions,
						control: this
					})
				]
			}).open();

			//this.frame.state('cropper').set( 'canSkipCrop', true );
			this.frame.$el.addClass( 'tainacan-header-image-modal' );
			this.frame.on( 'select', this.onSelect, this );
			this.frame.on( 'cropped', this.onCropped, this );
			this.frame.on( 'skippedcrop', this.onSkippedCrop, this );
			this.frame.on( 'close', () => {
				if ( this.params.onClose ) this.params.onClose();
			});
		},
		// Called on both skippedcrop and cropped states
		setImageFromAttachment: function( attachment ) {
			this.params.attachment = attachment;
			this.params.onSave(attachment);
		}

	}),

	// DocumentFileControl: similar to attachment, but used for items where the documents is of type file
	documentFileControl: wp.customize.MediaControl.extend({
        /**
		 * Create a media modal select frame, and store it so the instance can be reused when needed.
		 */
		initFrame: function() {

			wp.media.view.settings.post = {
				id: parseInt(this.params.relatedPostId),
				wp_customize: 'off'
			}
			wp.media.model.settings.post.nonce = this.params.nonce;
			wp.media.model.settings.post.id = parseInt(this.params.relatedPostId);

			this.frame = wp.media({
				button: {
					text: this.params.button_labels.frame_button
				},
				content: 'upload', // First view that is opened
				states: [
					new wp.media.controller.Library({
						title:     this.params.button_labels.frame_title,
						library: wp.media.query({
							uploadedTo: wp.media.view.settings.post.id,
							orderby: 'menuOrder',
							order: 'ASC',
							posts_per_page: -1,
							query: true
						}),
						autoSelect: true,
						multiple:  false,
						date:      false,
						sortable: true,
						filterable: 'unattached',
						uploadedTo: this.params.relatedPostId
					})
				]
			}).open();

			this.frame.$el.addClass( 'tainacan-document-modal' );
			// When a file is selected, run a callback.
			this.frame.on( 'select', () => {
				
                 // Get the attachment from the modal frame.
                var node,
                attachment,
				mejsSettings = window._wpmejsSettings || {};
				const mediaElementPlayer = window.MediaElementPlayer;
				attachment = this.frame.state().get( 'selection' ).first().toJSON();

                this.params.attachment = attachment;
				this.params.onSave(attachment);
                // Set the Customizer setting; the callback takes care of rendering.
                //this.setting( attachment.id );
                node = this.container.find( 'audio, video' ).get(0);

                // Initialize audio/video previews.
                if ( node && mediaElementPlayer ) {
                    this.player = new mediaElementPlayer( node, mejsSettings );
                } else {
                    this.cleanupPlayer();
                }
            });
			this.frame.on( 'close', () => {
				if ( this.params.onClose ) this.params.onClose();
			});
		}
    }),
}