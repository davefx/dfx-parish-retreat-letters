/**
 * Admin JavaScript for DFX Parish Retreat Letters
 *
 * @package DFXPRL
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Shared tools to return the pending letters of withdrawn attendants (bulk return, delete, empty retreat)
    var dfxprlReturns = {
        escapeHtml: function(text) {
            return $('<div>').text(text === undefined || text === null ? '' : String(text)).html();
        },

        // Fetch the letters that can still be returned: { retreat_id } or { attendant_id }
        fetch: function(params) {
            return $.post(dfxprlAdmin.ajaxurl, $.extend({ action: 'dfxprl_get_returnable_letters', nonce: dfxprlAdmin.nonce }, params))
                .then(function(response) {
                    if (!response.success) {
                        return $.Deferred().reject(response.data && response.data.message).promise();
                    }
                    return response.data.letters;
                });
        },

        // Return the letters one by one; resolves with { returned, failed: [ { letter, message } ] }
        run: function(letters, onProgress) {
            var messages = dfxprlAdmin.messages;
            var deferred = $.Deferred();
            var result = { returned: 0, failed: [] };
            var next = function(index) {
                if (index >= letters.length) {
                    deferred.resolve(result);
                    return;
                }
                if (onProgress) {
                    onProgress(index + 1, letters.length);
                }
                $.post(dfxprlAdmin.ajaxurl, {
                    action: 'dfxprl_return_letter',
                    nonce: dfxprlAdmin.nonce,
                    message_id: letters[index].id
                }).done(function(response) {
                    if (response.success) {
                        result.returned++;
                    } else {
                        result.failed.push({ letter: letters[index], message: (response.data && response.data.message) || messages.returnError });
                    }
                }).fail(function() {
                    result.failed.push({ letter: letters[index], message: messages.returnError });
                }).always(function() {
                    next(index + 1);
                });
            };
            next(0);
            return deferred.promise();
        },

        // Open a modal; buttons: [ { text, className, onClick($modal) } ]
        modal: function(title, bodyHtml, buttons) {
            var esc = dfxprlReturns.escapeHtml;
            $('#dfxprl-pending-letters-modal').remove();
            var $modal = $(
                '<div id="dfxprl-pending-letters-modal" class="dfxprl-modal-overlay">' +
                    '<div class="dfxprl-modal-dialog">' +
                        '<div class="dfxprl-modal-header"><h3>' + esc(title) + '</h3></div>' +
                        '<div class="dfxprl-modal-body"></div>' +
                        '<div class="dfxprl-modal-footer"></div>' +
                    '</div>' +
                '</div>'
            );
            $('body').append($modal);
            dfxprlReturns.fill($modal, bodyHtml, buttons);
            $modal.fadeIn(200);
            return $modal;
        },

        fill: function($modal, bodyHtml, buttons) {
            $modal.find('.dfxprl-modal-body').html(bodyHtml);
            var $footer = $modal.find('.dfxprl-modal-footer').empty();
            $.each(buttons, function(i, button) {
                $('<button type="button" class="button"></button>')
                    .addClass(button.className || '')
                    .text(button.text)
                    .on('click', function() { button.onClick($modal, $(this)); })
                    .appendTo($footer);
                $footer.append(' ');
            });
        },

        // Body that lists the letters that could not be returned, with the reason
        resultHtml: function(result) {
            var esc = dfxprlReturns.escapeHtml;
            var messages = dfxprlAdmin.messages;
            var html = '<p><strong>' + esc(messages.returnAllSummary.replace('%1$d', result.returned).replace('%2$d', result.failed.length)) + '</strong></p>';
            if (result.failed.length) {
                html += '<p>' + esc(messages.returnFailedIntro) + '</p><ul style="list-style: disc; margin-left: 20px;">' +
                    result.failed.map(function(item) {
                        return '<li>' + esc(item.letter.attendant) + ' &rarr; ' + esc(item.letter.email || '-') + '<br><small>' + esc(item.message) + '</small></li>';
                    }).join('') + '</ul>';
            }
            return html;
        },

        /*
         * Guide the user through the pending letters before an action that would delete them.
         * options: { title, intro, fetchParams, forceWarning (optional), onAllReturned, onForce (optional) }
         */
        pendingDialog: function(options) {
            var esc = dfxprlReturns.escapeHtml;
            var messages = dfxprlAdmin.messages;
            var reload = function() { window.location.reload(); };

            var askForce = function($modal) {
                var body = '<div class="dfxprl-warning-message"><p><strong>' + esc(options.forceWarning) + '</strong></p></div>' +
                    '<p><label><input type="checkbox" class="dfxprl-force-understood"> ' + esc(messages.forceConfirmCheckbox) + '</label></p>';
                dfxprlReturns.fill($modal, body, [
                    { text: messages.deleteWithoutReturnButton, className: 'button-link-delete dfxprl-force-confirm', onClick: function($m, $b) {
                        $b.prop('disabled', true);
                        options.onForce($m);
                    } },
                    { text: messages.cancelButton, onClick: function($m) { $m.remove(); } }
                ]);
                var $confirm = $modal.find('.dfxprl-force-confirm').prop('disabled', true);
                $modal.find('.dfxprl-force-understood').on('change', function() {
                    $confirm.prop('disabled', !this.checked);
                });
            };

            var showResult = function($modal, result) {
                var buttons;
                if (!result.failed.length) {
                    buttons = [{ text: messages.continueButton, className: 'button-primary', onClick: function($m) { $m.remove(); options.onAllReturned(); } }];
                } else {
                    buttons = [];
                    if (options.onForce) {
                        buttons.push({ text: messages.deleteWithoutReturnButton, className: 'button-link-delete', onClick: askForce });
                    }
                    buttons.push({ text: messages.closeButton, onClick: reload });
                }
                dfxprlReturns.fill($modal, dfxprlReturns.resultHtml(result), buttons);
            };

            var startReturn = function($modal) {
                dfxprlReturns.fill($modal, '<p class="dfxprl-return-progress">' + esc(messages.returnSending) + '</p>', []);
                dfxprlReturns.fetch(options.fetchParams).done(function(letters) {
                    dfxprlReturns.run(letters, function(current, total) {
                        $modal.find('.dfxprl-return-progress').text(messages.returnProgress.replace('%1$d', current).replace('%2$d', total));
                    }).done(function(result) {
                        showResult($modal, result);
                    });
                }).fail(function(message) {
                    dfxprlReturns.fill($modal, '<p>' + esc(message || messages.returnError) + '</p>', [{ text: messages.closeButton, onClick: reload }]);
                });
            };

            // Deleting without returning is only offered after some returns have failed
            var buttons = [
                { text: messages.returnPendingButton, className: 'button-primary', onClick: startReturn },
                { text: messages.cancelButton, onClick: function($m) { $m.remove(); } }
            ];

            return dfxprlReturns.modal(options.title, '<p>' + esc(options.intro) + '</p>', buttons);
        }
    };

    $(document).ready(function() {
        // Check if dfxprlAdmin is available
        if (typeof dfxprlAdmin === 'undefined') {
            console.warn('dfxprlAdmin is not defined. Admin functionality may be limited.');
            // Create a fallback object to prevent errors
            window.dfxprlAdmin = {
                ajaxurl: (typeof ajaxurl !== 'undefined') ? ajaxurl : '',
                nonce: '',
                messages: {
                    confirmDelete: 'Are you sure you want to delete this item?',
                    confirmDeleteAttendant: 'Are you sure you want to delete this attendant?',
                    confirmDeleteMessage: 'Are you sure you want to delete this message?',
                    deleteRetreatTitle: 'Delete Retreat - Confirmation Required',
                    deleteWarning: 'WARNING: This action cannot be undone!',
                    deleteWarningAttendants: 'All attendants for this retreat will be permanently deleted',
                    deleteWarningLetters: 'All letters and related information will be permanently deleted',
                    deleteWarningPermanent: 'This action is irreversible and cannot be restored',
                    typeRetreatName: 'To confirm deletion, please type the exact retreat name below:',
                    retreatNamePlaceholder: 'Type retreat name here...',
                    deleteButton: 'Delete Forever',
                    cancelButton: 'Cancel',
                    deleting: 'Deleting...',
                    deleteError: 'Error deleting item. Please try again.',
                    generating: 'Generating URL...',
                    generateError: 'Error generating message URL. Please try again.',
                    urlGenerated: 'Message URL generated successfully!',
                    urlCopied: 'URL copied to clipboard!',
                    copyError: 'Failed to copy URL. Please copy it manually.',
                    printing: 'Preparing for print...',
                    printError: 'Error preparing message for print. Please try again.',
                    downloading: 'Downloading...',
                    downloadError: 'Error downloading file. Please try again.',
                    messageDeleted: 'Message deleted successfully.'
                }
            };
        }
        // Add modal styles
        if (!$('#dfxprl-modal-styles').length) {
            $('<style id="dfxprl-modal-styles">' +
                '.dfxprl-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 100000; display: none; }' +
                '.dfxprl-modal-dialog { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; border-radius: 4px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-width: 500px; width: 90%; }' +
                '.dfxprl-modal-header { padding: 20px 20px 10px; border-bottom: 1px solid #ddd; position: relative; }' +
                '.dfxprl-modal-header h3 { margin: 0; font-size: 18px; color: #d63638; }' +
                // Only the cross in the corner: footer buttons that close a dialog share the class.
                '.dfxprl-modal-close:not(.button) { position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 24px; line-height: 1; cursor: pointer; color: #666; padding: 0; }' +
                '.dfxprl-modal-close:not(.button):hover { color: #000; }' +
                '.dfxprl-modal-body { padding: 20px; }' +
                '.dfxprl-warning-message { background: #fff8e5; border: 1px solid #f0b849; border-radius: 4px; padding: 15px; margin-bottom: 20px; }' +
                '.dfxprl-warning-message p { margin: 0 0 10px; }' +
                '.dfxprl-warning-message ul { margin: 0; padding-left: 20px; }' +
                '.dfxprl-confirmation-section p { margin: 10px 0; }' +
                '.dfxprl-confirmation-section input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }' +
                '.dfxprl-modal-footer { padding: 15px 20px; border-top: 1px solid #ddd; text-align: right; }' +
                '.dfxprl-modal-footer .button { margin-left: 10px; }' +
                '#dfxprl-print-log-modal .dfxprl-modal-dialog { max-width: 700px; }' +
                '#dfxprl-print-log-modal .dfxprl-modal-body table { margin: 0; }' +
                '#dfxprl-print-log-modal .dfxprl-modal-body th, #dfxprl-print-log-modal .dfxprl-modal-body td { padding: 8px 12px; }' +
            '</style>').appendTo('head');
        }
        // Handle delete retreat button clicks
        $('.dfxprl-delete-retreat').on('click', function(e) {
            e.preventDefault();

            var retreatId = $(this).data('retreat-id');
            var retreatName = $(this).data('retreat-name');
            var $row = $(this).closest('tr');
            var $button = $(this);

            // Show custom delete confirmation modal
            showDeleteRetreatModal(retreatId, retreatName, $row, $button);
        });

        // Function to show delete retreat confirmation modal
        function showDeleteRetreatModal(retreatId, retreatName, $row, $button) {
            // Create modal HTML
            var modalHtml =
                '<div id="dfxprl-delete-retreat-modal" class="dfxprl-modal-overlay">' +
                    '<div class="dfxprl-modal-dialog">' +
                        '<div class="dfxprl-modal-header">' +
                            '<h3>' + dfxprlAdmin.messages.deleteRetreatTitle + '</h3>' +
                        '</div>' +
                        '<div class="dfxprl-modal-body">' +
                            '<div class="dfxprl-warning-message">' +
                                '<p><strong>' + dfxprlAdmin.messages.deleteWarning + '</strong></p>' +
                                '<ul>' +
                                    '<li>' + dfxprlAdmin.messages.deleteWarningAttendants + '</li>' +
                                    '<li>' + dfxprlAdmin.messages.deleteWarningLetters + '</li>' +
                                    '<li>' + dfxprlAdmin.messages.deleteWarningPermanent + '</li>' +
                                '</ul>' +
                            '</div>' +
                            '<div class="dfxprl-confirmation-section">' +
                                '<p>' + dfxprlAdmin.messages.typeRetreatName + '</p>' +
                                '<p><strong>' + retreatName + '</strong></p>' +
                                '<input type="text" id="dfxprl-retreat-name-confirm" placeholder="' + dfxprlAdmin.messages.retreatNamePlaceholder + '" />' +
                            '</div>' +
                        '</div>' +
                        '<div class="dfxprl-modal-footer">' +
                            '<button type="button" id="dfxprl-confirm-delete" class="button button-primary" disabled>' + dfxprlAdmin.messages.deleteButton + '</button>' +
                            '<button type="button" id="dfxprl-cancel-delete" class="button">' + dfxprlAdmin.messages.cancelButton + '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            // Add modal to body
            $('body').append(modalHtml);

            var $modal = $('#dfxprl-delete-retreat-modal');
            var $confirmInput = $('#dfxprl-retreat-name-confirm');
            var $confirmButton = $('#dfxprl-confirm-delete');

            // Show modal
            $modal.fadeIn();
            $confirmInput.focus();

            // Check input as user types
            $confirmInput.on('input', function() {
                var enteredName = $(this).val().trim();
                if (enteredName === retreatName) {
                    $confirmButton.prop('disabled', false);
                } else {
                    $confirmButton.prop('disabled', true);
                }
            });

            // Handle cancel
            $('#dfxprl-cancel-delete, .dfxprl-modal-overlay').on('click', function(e) {
                if (e.target === this) {
                    $modal.fadeOut(function() {
                        $modal.remove();
                    });
                }
            });

            // Handle confirm delete
            $confirmButton.on('click', function() {
                $modal.fadeOut(function() {
                    $modal.remove();
                });

                // Disable button and show loading state
                $button.prop('disabled', true).text(dfxprlAdmin.messages.deleting);

                $.ajax({
                    url: dfxprlAdmin.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'dfxprl_delete_retreat',
                        retreat_id: retreatId,
                        retreat_name: retreatName,
                        nonce: dfxprlAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            // Remove the row with animation
                            $row.fadeOut(300, function() {
                                $(this).remove();

                                // Show success message
                                $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>')
                                    .insertAfter('.wp-header-end');
                            });
                        } else {
                            alert(response.data.message || dfxprlAdmin.messages.deleteError);
                            // Re-enable button
                            $button.prop('disabled', false).text(dfxprlAdmin.messages.deleteButton);
                        }
                    },
                    error: function() {
                        alert(dfxprlAdmin.messages.deleteError);
                        // Re-enable button
                        $button.prop('disabled', false).text(dfxprlAdmin.messages.deleteButton);
                    }
                });
            });
        }

        // Send an attendant status change (withdraw, reactivate, delete) and reload the list on success
        function changeAttendantStatus(action, $button, extra) {
            $button.prop('disabled', true);
            $.post(dfxprlAdmin.ajaxurl, $.extend({
                action: action,
                attendant_id: $button.data('attendant-id'),
                nonce: dfxprlAdmin.nonce
            }, extra || {})).done(function(response) {
                if (response.success) {
                    // Reload so the tabs, counters and summaries reflect the change
                    window.location.reload();
                } else {
                    alert((response.data && response.data.message) || dfxprlAdmin.messages.statusChangeError);
                    $button.prop('disabled', false);
                }
            }).fail(function() {
                alert(dfxprlAdmin.messages.statusChangeError);
                $button.prop('disabled', false);
            });
        }

        // Withdraw an attendant from the retreat
        $(document).on('click', '.dfxprl-withdraw-attendant', function(e) {
            e.preventDefault();
            if (confirm(dfxprlAdmin.messages.confirmWithdrawAttendant.replace('%s', $(this).data('attendant-name')))) {
                changeAttendantStatus('dfxprl_withdraw_attendant', $(this));
            }
        });

        // Bring a withdrawn attendant back to the retreat
        $(document).on('click', '.dfxprl-reactivate-attendant', function(e) {
            e.preventDefault();
            changeAttendantStatus('dfxprl_reactivate_attendant', $(this));
        });

        // Permanently delete a withdrawn attendant
        $(document).on('click', '.dfxprl-delete-attendant', function(e) {
            e.preventDefault();
            var $button = $(this);
            var messages = dfxprlAdmin.messages;
            // Letters that can go back to their senders are returned first, or deleted on purpose
            var returnable = parseInt($button.data('returnable-count'), 10) || 0;
            if (returnable > 0) {
                dfxprlReturns.pendingDialog({
                    title: messages.pendingLettersTitle,
                    intro: messages.pendingLettersAttendant.replace('%d', returnable),
                    fetchParams: { attendant_id: $button.data('attendant-id') },
                    forceWarning: messages.forceDeleteAttendantWarning.replace('%d', returnable),
                    onAllReturned: function() {
                        if (confirm(messages.confirmDeleteAttendant)) {
                            changeAttendantStatus('dfxprl_delete_attendant', $button);
                        } else {
                            window.location.reload();
                        }
                    },
                    onForce: function($modal) {
                        $modal.remove();
                        changeAttendantStatus('dfxprl_delete_attendant', $button, { force: 1 });
                    }
                });
                return;
            }
            if (confirm(messages.confirmDeleteAttendant)) {
                changeAttendantStatus('dfxprl_delete_attendant', $button);
            }
        });

        // Withdraw all attendants of the retreat (typed confirmation)
        $('.dfxprl-withdraw-all-attendants').on('click', function(e) {
            e.preventDefault();

            var $button = $(this);
            var retreatId = $button.data('retreat-id');
            var attendantCount = $button.data('attendant-count');
            var messages = dfxprlAdmin.messages;

            var $modal = $(
                '<div id="dfxprl-withdraw-all-attendants-modal" class="dfxprl-modal-overlay">' +
                    '<div class="dfxprl-modal-dialog">' +
                        '<div class="dfxprl-modal-header"><h3></h3></div>' +
                        '<div class="dfxprl-modal-body">' +
                            '<div class="dfxprl-warning-message">' +
                                '<p><strong class="dfxprl-withdraw-all-warning"></strong></p>' +
                                '<p class="dfxprl-withdraw-all-details"></p>' +
                            '</div>' +
                            '<div class="dfxprl-confirmation-section">' +
                                '<p><code style="background: #f0f0f1; padding: 5px 10px; display: inline-block;"></code></p>' +
                                '<p class="dfxprl-type-confirmation"></p>' +
                                '<input type="text" id="dfxprl-confirmation-text" />' +
                            '</div>' +
                        '</div>' +
                        '<div class="dfxprl-modal-footer">' +
                            '<button type="button" id="dfxprl-confirm-withdraw-all" class="button button-primary" disabled></button>' +
                            '<button type="button" id="dfxprl-cancel-withdraw-all" class="button"></button>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
            $modal.find('h3').text(messages.withdrawAllAttendantsTitle);
            $modal.find('.dfxprl-withdraw-all-warning').text(messages.withdrawAllAttendantsWarning.replace('%d', attendantCount));
            $modal.find('.dfxprl-withdraw-all-details').text(messages.withdrawAllAttendantsDetails);
            $modal.find('code').text(messages.confirmationText);
            $modal.find('.dfxprl-type-confirmation').text(messages.typeConfirmation);
            $modal.find('#dfxprl-confirmation-text').attr('placeholder', messages.confirmationPlaceholder);
            $modal.find('#dfxprl-confirm-withdraw-all').text(messages.withdrawAllButton);
            $modal.find('#dfxprl-cancel-withdraw-all').text(messages.cancelButton);

            $('body').append($modal);
            $modal.fadeIn();

            var $confirmInput = $modal.find('#dfxprl-confirmation-text').trigger('focus');
            var $confirmButton = $modal.find('#dfxprl-confirm-withdraw-all');

            function closeModal() {
                $modal.fadeOut(function() {
                    $modal.remove();
                });
            }

            $confirmInput.on('input', function() {
                $confirmButton.prop('disabled', $(this).val().trim() !== messages.confirmationText);
            });

            $modal.on('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });
            $modal.find('#dfxprl-cancel-withdraw-all').on('click', closeModal);

            $confirmButton.on('click', function() {
                closeModal();
                $button.prop('disabled', true).text(messages.withdrawing);

                $.post(dfxprlAdmin.ajaxurl, {
                    action: 'dfxprl_withdraw_all_attendants',
                    retreat_id: retreatId,
                    confirmation_text: messages.confirmationText,
                    nonce: dfxprlAdmin.nonce
                }).done(function(response) {
                    if (response.success) {
                        $('<div class="notice notice-success is-dismissible"><p></p></div>')
                            .find('p').text(response.data.message).end()
                            .insertAfter('.wp-header-end');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        alert((response.data && response.data.message) || messages.statusChangeError);
                        $button.prop('disabled', false).text(messages.withdrawAllButton);
                    }
                }).fail(function() {
                    alert(messages.statusChangeError);
                    $button.prop('disabled', false).text(messages.withdrawAllButton);
                });
            });
        });

        // Fill the translations of the retreat texts of a language with DeepL
        // The translations of the retreat texts are only used by the multilingual form
        $('#multilingual_enabled').on('change', function() {
            $('.dfxprl-form-translations-row').toggle(this.checked);
        });

        $('.dfxprl-translate-form-texts').on('click', function(e) {
            e.preventDefault();

            var $button = $(this);
            var $fields = $button.closest('.dfxprl-form-translation').find('[data-field]');
            var messages = dfxprlAdmin.messages;
            var written = $fields.filter(function() {
                return $.trim($(this).val()) !== '';
            }).length > 0;

            if (written && !confirm(messages.translateOverwrite)) {
                return;
            }

            var label = $button.text();
            $button.prop('disabled', true).text(messages.translating);

            $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_translate_form_texts',
                nonce: dfxprlAdmin.nonce,
                retreat_id: $button.data('retreat-id'),
                locale: $button.data('locale'),
                custom_message: $('#custom_message').val(),
                disclaimer_text: $('#disclaimer_text').val(),
                disclaimer_acceptance_text: $('#disclaimer_acceptance_text').val()
            }).done(function(response) {
                if (response.success) {
                    $fields.each(function() {
                        $(this).val(response.data.translations[$(this).data('field')] || '');
                    });
                } else {
                    alert((response.data && response.data.message) || messages.translateError);
                }
            }).fail(function() {
                alert(messages.translateError);
            }).always(function() {
                $button.prop('disabled', false).text(label);
            });
        });

        // Empty a finished retreat: delete all its attendants and letters (typed retreat name confirmation)
        $('.dfxprl-empty-retreat').on('click', function(e) {
            e.preventDefault();

            var $button = $(this);
            var returnable = parseInt($button.data('returnable-count'), 10) || 0;
            var messages = dfxprlAdmin.messages;

            // Letters of withdrawn attendants that can go back to their senders are returned first, or deleted on purpose
            if (returnable > 0) {
                dfxprlReturns.pendingDialog({
                    title: messages.pendingLettersTitle,
                    intro: messages.pendingLettersRetreat.replace('%d', returnable),
                    fetchParams: { retreat_id: $button.data('retreat-id') },
                    forceWarning: messages.forceEmptyRetreatWarning.replace('%d', returnable),
                    onAllReturned: function() {
                        openEmptyRetreatModal($button, false);
                    },
                    onForce: function($modal) {
                        $modal.remove();
                        openEmptyRetreatModal($button, true);
                    }
                });
                return;
            }
            openEmptyRetreatModal($button, false);
        });

        // Typed confirmation to empty the retreat; force also deletes the letters still to be returned
        function openEmptyRetreatModal($button, force) {
            var retreatId = $button.data('retreat-id');
            var retreatName = String($button.data('retreat-name'));
            var messages = dfxprlAdmin.messages;

            var $modal = $(
                '<div id="dfxprl-empty-retreat-modal" class="dfxprl-modal-overlay">' +
                    '<div class="dfxprl-modal-dialog">' +
                        '<div class="dfxprl-modal-header"><h3></h3></div>' +
                        '<div class="dfxprl-modal-body">' +
                            '<div class="dfxprl-warning-message">' +
                                '<p><strong class="dfxprl-empty-retreat-warning"></strong></p>' +
                                '<p class="dfxprl-empty-retreat-details"></p>' +
                                (force ? '<p><strong class="dfxprl-empty-retreat-forced"></strong></p>' : '') +
                            '</div>' +
                            '<div class="dfxprl-confirmation-section">' +
                                '<p class="dfxprl-type-confirmation"></p>' +
                                '<p><strong class="dfxprl-empty-retreat-name"></strong></p>' +
                                '<input type="text" id="dfxprl-empty-retreat-confirm" />' +
                            '</div>' +
                        '</div>' +
                        '<div class="dfxprl-modal-footer">' +
                            '<button type="button" id="dfxprl-confirm-empty-retreat" class="button button-primary" disabled></button>' +
                            '<button type="button" id="dfxprl-cancel-empty-retreat" class="button"></button>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
            $modal.find('h3').text(messages.emptyRetreatTitle);
            $modal.find('.dfxprl-empty-retreat-warning').text(messages.emptyRetreatWarning.replace('%d', $button.data('attendant-count')));
            $modal.find('.dfxprl-empty-retreat-details').text(messages.emptyRetreatDetails);
            $modal.find('.dfxprl-empty-retreat-forced').text(messages.emptyRetreatForced);
            $modal.find('.dfxprl-type-confirmation').text(messages.typeRetreatNameToEmpty);
            $modal.find('.dfxprl-empty-retreat-name').text(retreatName);
            $modal.find('#dfxprl-empty-retreat-confirm').attr('placeholder', messages.retreatNamePlaceholder);
            $modal.find('#dfxprl-confirm-empty-retreat').text(messages.emptyRetreatButton);
            $modal.find('#dfxprl-cancel-empty-retreat').text(messages.cancelButton);

            $('body').append($modal);
            $modal.fadeIn();

            var $confirmInput = $modal.find('#dfxprl-empty-retreat-confirm').trigger('focus');
            var $confirmButton = $modal.find('#dfxprl-confirm-empty-retreat');

            function closeModal() {
                $modal.fadeOut(function() {
                    $modal.remove();
                });
            }

            $confirmInput.on('input', function() {
                $confirmButton.prop('disabled', $(this).val().trim() !== retreatName);
            });

            $modal.on('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });
            $modal.find('#dfxprl-cancel-empty-retreat').on('click', closeModal);

            $confirmButton.on('click', function() {
                closeModal();
                $button.prop('disabled', true).text(messages.emptyingRetreat);

                $.post(dfxprlAdmin.ajaxurl, {
                    action: 'dfxprl_empty_retreat',
                    retreat_id: retreatId,
                    retreat_name: retreatName,
                    force: force ? 1 : 0,
                    nonce: dfxprlAdmin.nonce
                }).done(function(response) {
                    if (response.success) {
                        $('<div class="notice notice-success is-dismissible"><p></p></div>')
                            .find('p').text(response.data.message).end()
                            .insertAfter('.wp-header-end');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        alert((response.data && response.data.message) || messages.statusChangeError);
                        $button.prop('disabled', false).text(messages.emptyRetreatButton);
                    }
                }).fail(function() {
                    alert(messages.statusChangeError);
                    $button.prop('disabled', false).text(messages.emptyRetreatButton);
                });
            });
        }

        // Return every pending letter of the withdrawn attendants of the retreat
        $(document).on('click', '.dfxprl-return-pending-letters', function(e) {
            e.preventDefault();
            var $button = $(this);
            var messages = dfxprlAdmin.messages;
            dfxprlReturns.pendingDialog({
                title: messages.returnAllLettersTitle,
                intro: messages.returnPendingIntro.replace('%d', $button.data('returnable-count')),
                fetchParams: { retreat_id: $button.data('retreat-id') },
                onAllReturned: function() {
                    window.location.reload();
                }
            });
        });

        // Form validation for add/edit retreat
        $('form').on('submit', function(e) {
            var startDate = $('#start_date').val();
            var endDate = $('#end_date').val();

            if (startDate && endDate && new Date(endDate) < new Date(startDate)) {
                e.preventDefault();
                alert('End date cannot be before start date.');
                $('#end_date').focus();
                return false;
            }
        });

        // Auto-dismiss notices - disabled to prevent automatic hiding
        // $('.notice.is-dismissible').delay(5000).fadeOut();

        // Handle generate message URL button clicks
        $('.dfxprl-generate-url').on('click', function(e) {
            e.preventDefault();

            var attendantId = $(this).data('attendant-id');
            var $button = $(this);

            // Get localized text with fallbacks
            var generatingText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.generating)
                ? dfxprlAdmin.messages.generating
                : 'Generating URL...';
            var urlGeneratedText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.urlGenerated)
                ? dfxprlAdmin.messages.urlGenerated
                : 'Message URL generated successfully!';
            var generateErrorText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.generateError)
                ? dfxprlAdmin.messages.generateError
                : 'Error generating message URL. Please try again.';

            // Disable button and show loading state
            var originalHtml = $button.html();
            $button.prop('disabled', true).text(generatingText);

            var ajaxUrl = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.ajaxurl)
                ? dfxprlAdmin.ajaxurl
                : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
            var nonce = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.nonce)
                ? dfxprlAdmin.nonce
                : '';

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dfxprl_generate_message_url',
                    attendant_id: attendantId,
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Get attendant name and surnames from response
                        var attendantName = response.data.attendant_name || '';
                        var attendantSurnames = response.data.attendant_surnames || '';
                        
                        // Replace button with copy URL button (including attendant data attributes)
                        var newButton = '<button type="button" class="button button-small button-primary dfxprl-copy-url" ' +
                                       'data-url="' + escapeHtmlAttribute(response.data.url) + '" ' +
                                       'data-attendant-name="' + escapeHtmlAttribute(attendantName) + '" ' +
                                       'data-attendant-surnames="' + escapeHtmlAttribute(attendantSurnames) + '">' +
                                       escapeHtmlAttribute(dfxprlAdmin.messages.copyMessageUrl || 'Copy Message URL') + '</button>';
                        $button.replaceWith(newButton);

                        // Show success message
                        $('<div class="notice notice-success is-dismissible"><p>' + urlGeneratedText + '</p></div>')
                            .insertAfter('.wp-header-end');

                        // Auto-copy URL to clipboard with anchor
                        var anchor = createUrlAnchor(attendantName, attendantSurnames);
                        copyToClipboard(response.data.url + anchor);
                    } else {
                        alert(response.data.message || generateErrorText);
                        // Re-enable button
                        $button.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function() {
                    alert(generateErrorText);
                    // Re-enable button
                    $button.prop('disabled', false).html(originalHtml);
                }
            });
        });

        // Handle copy URL button clicks (using event delegation for dynamically added buttons)
        $(document).on('click', '.dfxprl-copy-url', function(e) {
            e.preventDefault();

            var url = $(this).data('url');
            var $button = $(this);
            
            // Get attendant name and surnames from data attributes
            var attendantName = $(this).data('attendant-name') || '';
            var attendantSurnames = $(this).data('attendant-surnames') || '';
            
            // Add anchor with attendant name and surnames
            var anchor = createUrlAnchor(attendantName, attendantSurnames);
            var urlWithAnchor = url + anchor;

            // Get localized text with fallbacks
            var urlCopiedText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.urlCopied)
                ? dfxprlAdmin.messages.urlCopied
                : 'URL copied to clipboard!';

            if (copyToClipboard(urlWithAnchor)) {
                // Temporarily change button text
                var originalText = $button.text();
                $button.text(urlCopiedText);
                setTimeout(function() {
                    $button.text(originalText);
                }, 2000);
            }
        });

        // Handle print message button clicks
        $('.dfxprl-print-message').on('click', function(e) {
            e.preventDefault();

            var messageId = $(this).data('message-id');
            var $button = $(this);

            // Get localized text with fallbacks
            var printingText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.printing)
                ? dfxprlAdmin.messages.printing
                : 'Preparing for print...';
            var printErrorText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.printError)
                ? dfxprlAdmin.messages.printError
                : 'Error preparing message for print. Please try again.';

            // Disable button and show loading state
            $button.prop('disabled', true).text(printingText);

            var ajaxUrl = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.ajaxurl)
                ? dfxprlAdmin.ajaxurl
                : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
            var nonce = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.nonce)
                ? dfxprlAdmin.nonce
                : '';

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dfxprl_print_message',
                    message_id: messageId,
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Refresh the Print Status cell in the row so the new count is reflected.
                        if (response.data && response.data.print_status_html) {
                            $button.closest('tr').find('.dfxprl-print-status-cell').html(response.data.print_status_html);
                        }
                        // Open print URL in new tab, forwarding any extra query params
                        var printUrl = response.data.print_url;
                        var params = new URLSearchParams(window.location.search);
                        // Remove admin page params — only forward dfxprl-specific extras
                        params.delete('page');
                        params.delete('attendant_id');
                        params.delete('paged');
                        params.delete('s');
                        params.delete('message_type');
                        params.delete('orderby');
                        params.delete('order');
                        var extra = params.toString();
                        if (extra) {
                            printUrl += (printUrl.indexOf('?') !== -1 ? '&' : '?') + extra;
                        }
                        window.open(printUrl, '_blank');
                    } else {
                        alert(response.data.message || printErrorText);
                    }
                    // Re-enable button
                    $button.prop('disabled', false).text('Print');
                },
                error: function() {
                    alert(printErrorText);
                    // Re-enable button
                    $button.prop('disabled', false).text('Print');
                }
            });
        });

        // Handle delete message button clicks
        $('.dfxprl-delete-message').on('click', function(e) {
            e.preventDefault();

            var messageId = $(this).data('message-id');
            var $row = $(this).closest('tr');

            // Get localized text with fallbacks
            var confirmMessage = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.confirmDeleteMessage)
                ? dfxprlAdmin.messages.confirmDeleteMessage
                : 'Are you sure you want to delete this message? This action cannot be undone.';
            var messageDeletedText = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.messages && dfxprlAdmin.messages.messageDeleted)
                ? dfxprlAdmin.messages.messageDeleted
                : 'Message deleted successfully.';

            if (!confirm(confirmMessage)) {
                return;
            }

            // Disable button and show loading state
            $(this).prop('disabled', true).text('Deleting...');

            var ajaxUrl = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.ajaxurl)
                ? dfxprlAdmin.ajaxurl
                : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
            var nonce = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.nonce)
                ? dfxprlAdmin.nonce
                : '';

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dfxprl_delete_message',
                    message_id: messageId,
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Remove the row with animation
                        $row.fadeOut(300, function() {
                            $(this).remove();

                            // Show success message
                            var successMessage = response.data.message || messageDeletedText;
                            $('<div class="notice notice-success is-dismissible"><p>' + successMessage + '</p></div>')
                                .insertAfter('.wp-header-end');
                        });
                    } else {
                        alert(response.data.message || 'Error deleting message.');
                        // Re-enable button
                        $('.dfxprl-delete-message[data-message-id="' + messageId + '"]')
                            .prop('disabled', false)
                            .text('Delete');
                    }
                },
                error: function() {
                    alert('Error deleting message. Please try again.');
                    // Re-enable button
                    $('.dfxprl-delete-message[data-message-id="' + messageId + '"]')
                        .prop('disabled', false)
                        .text('Delete');
                }
            });
        });

        // Handle view print log clicks (delegated so re-rendered cells still respond)
        $(document).on('click', '.dfxprl-view-print-log', function(e) {
            e.preventDefault();

            var messageId = $(this).data('message-id');

            var ajaxUrl = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.ajaxurl)
                ? dfxprlAdmin.ajaxurl
                : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
            var nonce = (typeof dfxprlAdmin !== 'undefined' && dfxprlAdmin.nonce)
                ? dfxprlAdmin.nonce
                : '';

            // Show loading state
            showPrintLogModal(messageId, null, true);

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dfxprl_get_print_log',
                    message_id: messageId,
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        showPrintLogModal(messageId, response.data, false);
                    } else {
                        alert(response.data.message || 'Error loading print history.');
                        closePrintLogModal();
                    }
                },
                error: function() {
                    alert('Error loading print history. Please try again.');
                    closePrintLogModal();
                }
            });
        });

        // Function to show print log modal
        function showPrintLogModal(messageId, data, loading) {
            // Remove existing modal if any
            $('#dfxprl-print-log-modal').remove();

            var modalHtml = '';

            if (loading) {
                modalHtml =
                    '<div id="dfxprl-print-log-modal" class="dfxprl-modal-overlay">' +
                        '<div class="dfxprl-modal-dialog">' +
                            '<div class="dfxprl-modal-header">' +
                                '<h3>Print History</h3>' +
                                '<button type="button" class="dfxprl-modal-close" aria-label="Close">&times;</button>' +
                            '</div>' +
                            '<div class="dfxprl-modal-body">' +
                                '<p>Loading print history...</p>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
            } else {
                var logsTable = '';
                if (data.logs && data.logs.length > 0) {
                    logsTable = '<table class="widefat fixed striped">' +
                        '<thead>' +
                            '<tr>' +
                                '<th>User</th>' +
                                '<th>Date & Time</th>' +
                                '<th>IP Address</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>';

                    for (var i = 0; i < data.logs.length; i++) {
                        var log = data.logs[i];
                        logsTable += '<tr>' +
                            '<td>' + log.user_name + '</td>' +
                            '<td>' + log.printed_at + '</td>' +
                            '<td>' + log.ip_address + '</td>' +
                        '</tr>';
                    }

                    logsTable += '</tbody></table>';
                } else {
                    logsTable = '<p>No print history available for this message.</p>';
                }

                modalHtml =
                    '<div id="dfxprl-print-log-modal" class="dfxprl-modal-overlay">' +
                        '<div class="dfxprl-modal-dialog" style="max-width: 700px;">' +
                            '<div class="dfxprl-modal-header">' +
                                '<h3>Print History (Total: ' + data.total_count + ')</h3>' +
                                '<button type="button" class="dfxprl-modal-close" aria-label="Close">&times;</button>' +
                            '</div>' +
                            '<div class="dfxprl-modal-body">' +
                                logsTable +
                            '</div>' +
                        '</div>' +
                    '</div>';
            }

            $('body').append(modalHtml);
            $('#dfxprl-print-log-modal').show();

            // Handle close button clicks
            $('.dfxprl-modal-close').on('click', function(e) {
                e.preventDefault();
                closePrintLogModal();
            });

            // Handle backdrop clicks
            $('#dfxprl-print-log-modal').on('click', function(e) {
                if (e.target === this) {
                    closePrintLogModal();
                }
            });
        }

        // Function to close print log modal
        function closePrintLogModal() {
            $('#dfxprl-print-log-modal').fadeOut(200, function() {
                $(this).remove();
            });
        }

        // Helper function to escape HTML attributes
        function escapeHtmlAttribute(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Function to create URL-safe anchor from attendant name and surnames using initials
        function createUrlAnchor(name, surnames) {
            // Combine name and surnames
            var fullName = (name + ' ' + surnames).trim();
            
            // Return empty string if no name provided
            if (!fullName) {
                return '';
            }
            
            // Normalize Unicode characters to decomposed form and remove diacritics
            // This converts accented characters to their base forms (e.g., é -> e, ñ -> n)
            var normalized = fullName;
            if (typeof fullName.normalize === 'function') {
                normalized = fullName.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            }
            
            // Split into words and extract first letter of each word
            var words = normalized.split(/\s+/);
            var initials = words
                .filter(function(word) {
                    // Filter out empty words
                    return word.length > 0;
                })
                .map(function(word) {
                    return word.charAt(0).toLowerCase();
                })
                .filter(function(initial) {
                    // Only keep single alphanumeric initials
                    return /^[a-z0-9]$/.test(initial);
                })
                .join('');
            
            return initials ? '/#' + initials : '';
        }

        // Function to copy text to clipboard
        function copyToClipboard(text) {
            if (navigator.clipboard && window.isSecureContext) {
                // Use the Clipboard API if available
                navigator.clipboard.writeText(text).then(function() {
                    return true;
                }).catch(function() {
                    return fallbackCopyToClipboard(text);
                });
                return true;
            } else {
                // Fallback for older browsers
                return fallbackCopyToClipboard(text);
            }
        }

        // Fallback copy method for older browsers
        function fallbackCopyToClipboard(text) {
            var textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();

            try {
                var successful = document.execCommand('copy');
                document.body.removeChild(textArea);
                return successful;
            } catch (err) {
                document.body.removeChild(textArea);
                return false;
            }
        }

        // Handle invitation message button clicks
        $('.dfxprl-show-invitation-message').on('click', function(e) {
            e.preventDefault();
            
            var attendantId = $(this).data('attendant-id');
            var retreatId = $(this).data('retreat-id');
            var $button = $(this);
            
            // Show loading state
            // The button may be just an icon, so it shows it is busy without changing its content
            $button.prop('disabled', true).addClass('dfxprl-busy').attr('aria-busy', 'true');
            
            // Make AJAX request to get the expanded message
            $.ajax({
                url: dfxprlAdmin.ajaxurl,
                type: 'POST',
                data: {
                    action: 'dfxprl_get_invitation_message',
                    nonce: dfxprlAdmin.nonce,
                    attendant_id: attendantId,
                    retreat_id: retreatId
                },
                success: function(response) {
                    $button.prop('disabled', false).removeClass('dfxprl-busy').removeAttr('aria-busy');
                    
                    if (response.success) {
                        showInvitationMessageModal(response.data.message);
                    } else {
                        alert(response.data.message || dfxprlAdmin.messages.loadMessageError);
                    }
                },
                error: function() {
                    $button.prop('disabled', false).removeClass('dfxprl-busy').removeAttr('aria-busy');
                    alert(dfxprlAdmin.messages.loadMessageError);
                }
            });
        });

        // Show invitation message modal
        function showInvitationMessageModal(message) {
            // Create modal if it doesn't exist
            if (!$('#dfxprl-invitation-modal').length) {
                $('body').append(
                    '<div id="dfxprl-invitation-modal" class="dfxprl-modal-overlay">' +
                        '<div class="dfxprl-modal-dialog">' +
                            '<div class="dfxprl-modal-header">' +
                                '<h3>' + (dfxprlAdmin.messages.invitationMessageTitle || 'Invitation Message') + '</h3>' +
                                '<button class="dfxprl-modal-close">&times;</button>' +
                            '</div>' +
                            '<div class="dfxprl-modal-body">' +
                                '<div class="dfxprl-message-content" style="background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; padding: 15px; margin-bottom: 15px; white-space: pre-wrap; font-family: monospace; max-height: 400px; overflow-y: auto;"></div>' +
                            '</div>' +
                            '<div class="dfxprl-modal-footer">' +
                                '<button class="button button-primary dfxprl-copy-message">' + (dfxprlAdmin.messages.copyMessage || 'Copy Message') + '</button>' +
                                '<button class="button dfxprl-modal-close">' + (dfxprlAdmin.messages.cancelButton || 'Close') + '</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>'
                );
                
                // Handle close button clicks
                $('#dfxprl-invitation-modal').on('click', '.dfxprl-modal-close', function() {
                    $('#dfxprl-invitation-modal').fadeOut(200);
                });
                
                // Handle copy button click
                $('#dfxprl-invitation-modal').on('click', '.dfxprl-copy-message', function() {
                    var messageText = $('#dfxprl-invitation-modal .dfxprl-message-content').text();
                    
                    if (copyToClipboard(messageText)) {
                        alert(dfxprlAdmin.messages.messageCopied || 'Message copied to clipboard!');
                        $('#dfxprl-invitation-modal').fadeOut(200);
                    } else {
                        alert(dfxprlAdmin.messages.messageCopyError || 'Failed to copy message.');
                    }
                });
                
                // Close on overlay click
                $('#dfxprl-invitation-modal').on('click', function(e) {
                    if ($(e.target).is('#dfxprl-invitation-modal')) {
                        $(this).fadeOut(200);
                    }
                });
            }
            
            // Set the message content and show the modal
            $('#dfxprl-invitation-modal .dfxprl-message-content').text(message);
            $('#dfxprl-invitation-modal').fadeIn(200);
        }
    });

    // Return letters of withdrawn attendants to their senders by email
    $(function() {
        var messages = dfxprlAdmin.messages;

        function escapeHtml(text) {
            return $('<div>').text(text === undefined || text === null ? '' : String(text)).html();
        }

        // Show a modal with the given body and a primary button; onConfirm receives the modal
        function openReturnModal(title, bodyHtml, buttonText, onConfirm) {
            $('#dfxprl-return-letter-modal').remove();
            var $modal = $(
                '<div id="dfxprl-return-letter-modal" class="dfxprl-modal-overlay">' +
                    '<div class="dfxprl-modal-dialog">' +
                        '<div class="dfxprl-modal-header">' +
                            '<h3>' + escapeHtml(title) + '</h3>' +
                            '<button type="button" class="dfxprl-modal-close">&times;</button>' +
                        '</div>' +
                        '<div class="dfxprl-modal-body">' + bodyHtml + '</div>' +
                        '<div class="dfxprl-modal-footer">' +
                            '<button type="button" class="button button-primary dfxprl-return-confirm">' + escapeHtml(buttonText) + '</button> ' +
                            '<button type="button" class="button dfxprl-return-cancel">' + escapeHtml(messages.cancelButton || 'Cancel') + '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
            $('body').append($modal);
            $modal.on('click', '.dfxprl-modal-close, .dfxprl-return-cancel', function() {
                $modal.remove();
            });
            $modal.on('click', '.dfxprl-return-confirm', function() {
                var $button = $(this);
                $button.prop('disabled', true).text(messages.returnSending);
                $modal.find('.dfxprl-modal-close, .dfxprl-return-cancel').prop('disabled', true);
                onConfirm($modal);
            });
            $modal.fadeIn(200);
            return $modal;
        }

        function returnLetter(messageId) {
            return $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_return_letter',
                nonce: dfxprlAdmin.nonce,
                message_id: messageId
            });
        }

        // Preview and return one letter
        $(document).on('click', '.dfxprl-return-letter', function(e) {
            e.preventDefault();
            var $button = $(this);
            var messageId = $button.data('message-id');
            $button.prop('disabled', true);

            $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_return_letter_preview',
                nonce: dfxprlAdmin.nonce,
                message_id: messageId
            }).done(function(response) {
                $button.prop('disabled', false);
                if (!response.success) {
                    alert(response.data && response.data.message ? response.data.message : messages.returnError);
                    return;
                }
                var data = response.data;
                var body =
                    '<p><strong>' + escapeHtml(messages.returnTo) + ':</strong> ' + escapeHtml(data.to) + '</p>' +
                    '<p><strong>' + escapeHtml(messages.returnSubject) + ':</strong> ' + escapeHtml(data.subject) + '</p>' +
                    '<div class="dfxprl-return-preview" style="background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; padding: 0 15px; max-height: 320px; overflow-y: auto;">' + data.html + '</div>' +
                    '<p><strong>' + escapeHtml(messages.returnAttachments) + ':</strong> ' + escapeHtml(data.attachments.join(', ')) + '</p>';
                if (data.print_count > 0) {
                    body += '<div class="notice notice-warning inline"><p>' + escapeHtml(messages.returnPrintedWarning.replace('%d', data.print_count)) + '</p></div>';
                }

                openReturnModal(messages.returnLetterTitle, body, messages.returnSendButton, function($modal) {
                    returnLetter(messageId).done(function(result) {
                        $modal.remove();
                        if (result.success) {
                            alert(result.data.message);
                            window.location.reload();
                        } else {
                            alert(result.data && result.data.message ? result.data.message : messages.returnError);
                        }
                    }).fail(function() {
                        $modal.remove();
                        alert(messages.returnError);
                    });
                });
            }).fail(function() {
                $button.prop('disabled', false);
                alert(messages.returnError);
            });
        });

        // Return every letter on the page that has a sender email, one by one
        $(document).on('click', '.dfxprl-return-all-letters', function(e) {
            e.preventDefault();
            var letters = $('.dfxprl-return-letter').map(function() {
                return { id: $(this).data('message-id'), email: $(this).data('email'), attendant: $(this).data('attendant') || '' };
            }).get();
            if (!letters.length) {
                return;
            }

            var body =
                '<p>' + escapeHtml(messages.returnAllDetails) + '</p>' +
                '<p><strong>' + escapeHtml(messages.returnRecipients) + ':</strong></p>' +
                '<ul style="list-style: disc; margin-left: 20px;">' +
                letters.map(function(letter) { return '<li>' + escapeHtml(letter.email) + '</li>'; }).join('') +
                '</ul>';

            openReturnModal(messages.returnAllLettersTitle, body, messages.returnSendAllButton, function($modal) {
                $modal.remove();
                var $progress = dfxprlReturns.modal(messages.returnAllLettersTitle, '<p class="dfxprl-return-progress">' + escapeHtml(messages.returnSending) + '</p>', []);
                dfxprlReturns.run(letters, function(current, total) {
                    $progress.find('.dfxprl-return-progress').text(messages.returnProgress.replace('%1$d', current).replace('%2$d', total));
                }).done(function(result) {
                    dfxprlReturns.fill($progress, dfxprlReturns.resultHtml(result), [
                        { text: messages.closeButton, className: 'button-primary', onClick: function() { window.location.reload(); } }
                    ]);
                });
            });
        });
    });


    // Custom attendant fields editor (retreat add/edit page)
    $(function() {
        var $container = $('#dfxprl-custom-fields');
        if (!$container.length) {
            return;
        }

        function slugify(text) {
            return text.normalize('NFD').replace(/[̀-ͯ]/g, '')
                .toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').substring(0, 64);
        }

        function syncCard($card) {
            $card.find('.dfxprl-cf-options').toggle($card.find('.dfxprl-cf-type').val() === 'select');

            var showInList = $card.find('.dfxprl-cf-show-in-list').is(':checked');
            var $sortable = $card.find('.dfxprl-cf-sortable').prop('disabled', !showInList);
            if (!showInList) {
                $sortable.prop('checked', false);
            }

            // Editing can never be broader than viewing
            var managersOnly = $card.find('.dfxprl-cf-view').val() === 'manager';
            var $edit = $card.find('.dfxprl-cf-edit');
            $edit.find('option[value="message_manager"]').prop('disabled', managersOnly);
            if (managersOnly) {
                $edit.val('manager');
            }
        }

        $container.find('.dfxprl-cf-card').each(function() {
            syncCard($(this));
        });

        $container.on('change', '.dfxprl-cf-type, .dfxprl-cf-show-in-list, .dfxprl-cf-view', function() {
            syncCard($(this).closest('.dfxprl-cf-card'));
        });

        // Suggest a slug for new fields until the user types one
        $container.on('input', '.dfxprl-cf-new .dfxprl-cf-name', function() {
            var $slug = $(this).closest('.dfxprl-cf-card').find('.dfxprl-cf-slug');
            if (!$slug.data('touched')) {
                $slug.val(slugify($(this).val()));
            }
        });
        $container.on('input', '.dfxprl-cf-slug', function() {
            $(this).data('touched', true);
        });

        $('.dfxprl-add-custom-field').on('click', function() {
            var html = $('#dfxprl-custom-field-template').html().replace(/__INDEX__/g, 'new' + Date.now());
            var $card = $(html);
            $container.append($card);
            syncCard($card);
            $card.find('.dfxprl-cf-name').trigger('focus');
        });

        $container.on('click', '.dfxprl-remove-custom-field', function() {
            var $card = $(this).closest('.dfxprl-cf-card');
            if ($card.hasClass('dfxprl-cf-new')) {
                $card.remove();
                return;
            }
            if (confirm(dfxprlAdmin.messages.confirmRemoveCustomField)) {
                $card.find('.dfxprl-cf-delete').val('1');
                $card.hide();
            }
        });
    });

    // Attendant contact log (attendant edit page and list modal)
    $(function() {
        function request($log, data, $button) {
            $button.prop('disabled', true);
            data.nonce = dfxprlAdmin.nonce;
            return $.post(dfxprlAdmin.ajaxurl, data).done(function(response) {
                if (response.success) {
                    $log.find('.dfxprl-log-entries').html(response.data.html);
                    // Keep the Contact Log column of the attendants list in sync
                    if (response.data.cell) {
                        $('.dfxprl-attendants-table td[data-column="contact_log"]').filter(function() {
                            return String($(this).find('.dfxprl-open-log').data('attendant-id')) === String($log.data('attendant-id'));
                        }).replaceWith(response.data.cell);
                    }
                } else {
                    alert((response.data && response.data.message) || dfxprlAdmin.messages.logError);
                }
            }).fail(function() {
                alert(dfxprlAdmin.messages.logError);
            }).always(function() {
                $button.prop('disabled', false);
            });
        }

        $(document).on('click', '.dfxprl-attendant-log .dfxprl-log-add', function() {
            var $log = $(this).closest('.dfxprl-attendant-log');
            var $content = $log.find('.dfxprl-log-new .dfxprl-log-content');
            if (!$content.val().trim()) {
                alert(dfxprlAdmin.messages.logEmpty);
                return;
            }
            request($log, {
                action: 'dfxprl_log_add',
                attendant_id: $log.data('attendant-id'),
                entry_date: $log.find('.dfxprl-log-new .dfxprl-log-date').val(),
                content: $content.val()
            }, $(this)).done(function(response) {
                if (response.success) {
                    $content.val('');
                }
            });
        });

        $(document).on('click', '.dfxprl-attendant-log .dfxprl-log-edit', function() {
            var $entry = $(this).closest('.dfxprl-log-entry');
            var $form = $('<div class="dfxprl-log-edit-form">' +
                '<p><input type="date" class="dfxprl-log-date"></p>' +
                '<p><textarea class="large-text dfxprl-log-content" rows="3"></textarea></p>' +
                '<p><button type="button" class="button button-primary button-small dfxprl-log-save"></button> ' +
                '<button type="button" class="button button-small dfxprl-log-cancel"></button></p>' +
                '</div>');
            $form.find('.dfxprl-log-date').val($entry.attr('data-entry-date'));
            $form.find('.dfxprl-log-content').val($entry.attr('data-content'));
            $form.find('.dfxprl-log-save').text(dfxprlAdmin.messages.save);
            $form.find('.dfxprl-log-cancel').text(dfxprlAdmin.messages.cancelButton);
            $entry.children('.dfxprl-log-entry-content, .dfxprl-log-entry-actions').hide();
            $entry.children('.dfxprl-log-entry-meta').after($form);
        });

        $(document).on('click', '.dfxprl-attendant-log .dfxprl-log-cancel', function() {
            var $entry = $(this).closest('.dfxprl-log-entry');
            $entry.find('.dfxprl-log-edit-form').remove();
            $entry.children('.dfxprl-log-entry-content, .dfxprl-log-entry-actions').show();
        });

        $(document).on('click', '.dfxprl-attendant-log .dfxprl-log-save', function() {
            var $entry = $(this).closest('.dfxprl-log-entry');
            var content = $entry.find('.dfxprl-log-edit-form .dfxprl-log-content').val();
            if (!content.trim()) {
                alert(dfxprlAdmin.messages.logEmpty);
                return;
            }
            request($(this).closest('.dfxprl-attendant-log'), {
                action: 'dfxprl_log_update',
                entry_id: $entry.data('entry-id'),
                entry_date: $entry.find('.dfxprl-log-edit-form .dfxprl-log-date').val(),
                content: content
            }, $(this));
        });

        $(document).on('click', '.dfxprl-attendant-log .dfxprl-log-delete', function() {
            if (!confirm(dfxprlAdmin.messages.confirmDeleteLogEntry)) {
                return;
            }
            request($(this).closest('.dfxprl-attendant-log'), {
                action: 'dfxprl_log_delete',
                entry_id: $(this).closest('.dfxprl-log-entry').data('entry-id')
            }, $(this));
        });

        // Contact log modal from the attendants list
        function closeLogModal() {
            $('#dfxprl-log-modal').fadeOut(150, function() {
                $(this).remove();
            });
        }

        $(document).on('click', '.dfxprl-open-log', function() {
            var attendantId = $(this).data('attendant-id');
            var $modal = $('<div id="dfxprl-log-modal" class="dfxprl-modal-overlay">' +
                '<div class="dfxprl-modal-dialog">' +
                    '<div class="dfxprl-modal-header"><h3></h3>' +
                    '<button type="button" class="dfxprl-modal-close" aria-label="Close">&times;</button></div>' +
                    '<div class="dfxprl-modal-body"><p class="description"></p></div>' +
                '</div></div>');
            $modal.find('h3').text(dfxprlAdmin.messages.contactLogTitle + ' — ' + $(this).data('attendant-name'));
            $modal.find('.dfxprl-modal-close').attr('aria-label', dfxprlAdmin.messages.cancelButton);
            $modal.find('.dfxprl-modal-body .description').text(dfxprlAdmin.messages.loadingMessage);
            $('#dfxprl-log-modal').remove();
            $('body').append($modal);
            $modal.fadeIn(150);

            $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_log_get',
                nonce: dfxprlAdmin.nonce,
                attendant_id: attendantId
            }).done(function(response) {
                if (response.success) {
                    $modal.find('.dfxprl-modal-body').html(response.data.html);
                    $modal.find('.dfxprl-log-new .dfxprl-log-content').trigger('focus');
                } else {
                    $modal.find('.dfxprl-modal-body').text((response.data && response.data.message) || dfxprlAdmin.messages.logError);
                }
            }).fail(function() {
                $modal.find('.dfxprl-modal-body').text(dfxprlAdmin.messages.logError);
            });
        });

        $(document).on('click', '#dfxprl-log-modal .dfxprl-modal-close', closeLogModal);
        $(document).on('click', '#dfxprl-log-modal', function(e) {
            if (e.target === this) {
                closeLogModal();
            }
        });
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $('#dfxprl-log-modal').length && !$(e.target).closest('.dfxprl-log-edit-form').length) {
                closeLogModal();
            }
        });
    });

    // The surnames go under the name only when not all the columns of the attendants list fit
    $(function() {
        var $table = $('.dfxprl-attendants-table');
        var $pane = $table.closest('.dfxprl-table-scroll');
        if (!$pane.length) {
            return;
        }
        function fitNames() {
            $table.removeClass('dfxprl-compact-names');
            if ($pane[0].scrollWidth > $pane[0].clientWidth + 1) {
                $table.addClass('dfxprl-compact-names');
            }
        }
        var timer;
        $(window).on('resize', function() {
            clearTimeout(timer);
            timer = setTimeout(fitNames, 100);
        });
        $(document).on('dfxprl:columns-changed', fitNames);
        fitNames();
    });

    // Inline editing of attendant fields in the attendants list
    $(function() {
        var $table = $('.dfxprl-attendants-table');
        if (!$table.length) {
            return;
        }

        function buildEditor($cell) {
            var type = $cell.attr('data-edit-type');
            var value = $cell.attr('data-value') || '';
            var $input;

            switch (type) {
                case 'textarea':
                    $input = $('<textarea rows="3" class="dfxprl-inline-input"></textarea>').val(value);
                    break;
                case 'date':
                    $input = $('<input type="date" class="dfxprl-inline-input">').val(value);
                    break;
                case 'number':
                    $input = $('<input type="number" step="any" class="dfxprl-inline-input">').val(value);
                    if ($cell.attr('data-column') === 'physical_letters') {
                        $input.attr({ min: 0, step: 1 });
                    }
                    break;
                case 'checkbox':
                    $input = $('<label class="dfxprl-inline-input"><input type="checkbox" value="1"> ' + $('<span>').text(dfxprlAdmin.messages.yes).html() + '</label>');
                    $input.find('input').prop('checked', value === '1');
                    break;
                case 'select':
                    $input = $('<select class="dfxprl-inline-input"></select>');
                    $input.append($('<option value="">').text('—'));
                    var options = JSON.parse($cell.attr('data-options') || '[]');
                    if (value && options.indexOf(value) === -1) {
                        options.push(value);
                    }
                    $.each(options, function(i, option) {
                        $input.append($('<option>').val(option).text(option));
                    });
                    $input.val(value);
                    break;
                case 'name':
                    // The name on top and the surnames below it
                    $input = $('<input type="text" class="dfxprl-inline-input dfxprl-inline-name">').val(value)
                        .attr({ placeholder: dfxprlAdmin.messages.nameLabel, 'aria-label': dfxprlAdmin.messages.nameLabel })
                        .add($('<input type="text" class="dfxprl-inline-input dfxprl-inline-surnames">').val($cell.attr('data-value-surnames') || '')
                        .attr({ placeholder: dfxprlAdmin.messages.surnamesLabel, 'aria-label': dfxprlAdmin.messages.surnamesLabel }));
                    break;
                default:
                    $input = $('<input type="text" class="dfxprl-inline-input">').val(value);
            }

            return $('<div class="dfxprl-inline-editor"></div>').append($input).append(
                '<div class="dfxprl-inline-buttons">' +
                '<button type="button" class="button button-primary button-small dfxprl-inline-save"></button> ' +
                '<button type="button" class="button button-small dfxprl-inline-cancel"></button>' +
                '</div>'
            );
        }

        function editorValue($cell) {
            var $editor = $cell.find('.dfxprl-inline-editor');
            if ($cell.attr('data-edit-type') === 'checkbox') {
                return $editor.find('input[type=checkbox]').is(':checked') ? '1' : '';
            }
            return $editor.find('.dfxprl-inline-input').first().val();
        }

        function cancel($cell) {
            $cell.html($cell.data('original-html')).removeClass('dfxprl-inline-editing');
        }

        function save($cell) {
            var value = editorValue($cell);
            var surnames = $cell.find('.dfxprl-inline-surnames').val();
            if ($cell.attr('data-required') && (!String(value).trim() || (surnames !== undefined && !String(surnames).trim()))) {
                alert(dfxprlAdmin.messages.fieldRequired);
                return;
            }
            var $buttons = $cell.find('.dfxprl-inline-buttons button').prop('disabled', true);
            $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_inline_update',
                nonce: dfxprlAdmin.nonce,
                attendant_id: $cell.attr('data-attendant-id'),
                column: $cell.attr('data-column'),
                value: value,
                surnames: surnames
            }).done(function(response) {
                if (response.success) {
                    var $row = $cell.closest('tr');
                    $cell.replaceWith(response.data.html);
                    $.each(response.data.related_cells || [], function(i, html) {
                        var $related = $(html);
                        $row.children('td[data-column="' + $related.attr('data-column') + '"]').replaceWith($related);
                    });
                    if (response.data.letters_summary) {
                        $('.dfxprl-letters-summary').html(response.data.letters_summary);
                    }
                } else {
                    alert((response.data && response.data.message) || dfxprlAdmin.messages.inlineError);
                    $buttons.prop('disabled', false);
                }
            }).fail(function() {
                alert(dfxprlAdmin.messages.inlineError);
                $buttons.prop('disabled', false);
            });
        }

        $table.on('click', 'td.dfxprl-inline-editable', function(e) {
            var $cell = $(this);
            // Links and buttons inside the cell keep working, and a cell being edited stays as is
            if ($cell.hasClass('dfxprl-inline-editing') || $(e.target).closest('a, button, .dfxprl-inline-editor').length) {
                return;
            }
            // Only one cell is edited at a time
            $table.find('td.dfxprl-inline-editing').each(function() {
                cancel($(this));
            });
            $cell.data('original-html', $cell.html()).addClass('dfxprl-inline-editing');
            var $editor = buildEditor($cell);
            $editor.find('.dfxprl-inline-save').text(dfxprlAdmin.messages.save);
            $editor.find('.dfxprl-inline-cancel').text(dfxprlAdmin.messages.cancelButton);
            $cell.empty().append($editor);
            $editor.find('input:not([type=checkbox]), select, textarea').first().trigger('focus').trigger('select');
        });

        $table.on('click', '.dfxprl-inline-save', function() {
            save($(this).closest('td'));
        });
        $table.on('click', '.dfxprl-inline-cancel', function() {
            cancel($(this).closest('td'));
        });
        $table.on('keydown', '.dfxprl-inline-editor', function(e) {
            var $cell = $(this).closest('td');
            if (e.key === 'Escape') {
                e.preventDefault();
                cancel($cell);
            } else if (e.key === 'Enter' && (!$(e.target).is('textarea') || e.ctrlKey || e.metaKey)) {
                // Enter saves; in long texts Enter adds a new line and Ctrl+Enter saves
                e.preventDefault();
                save($cell);
            }
        });
    });

    // Attendants list column reordering (retreat managers only)
    $(function() {
        var $table = $('.dfxprl-attendants-table[data-retreat-id]');
        if (!$table.length || !$.fn.sortable) {
            return;
        }
        var retreatId = $table.data('retreat-id');
        var $headerRow = $table.find('thead tr');
        var $reset = $('.dfxprl-reset-column-order');

        function currentOrder() {
            return $headerRow.children('th[data-column]').map(function() {
                return $(this).attr('data-column');
            }).get();
        }

        // Move every row's cells to match the header order (Actions stays last)
        function applyOrderToRows(order) {
            $table.find('tbody tr').each(function() {
                var $row = $(this);
                var $actions = $row.children('td:not([data-column])').last();
                $.each(order, function(i, key) {
                    var $cell = $row.children('td[data-column="' + key + '"]');
                    if ($cell.length) {
                        if ($actions.length) {
                            $cell.insertBefore($actions);
                        } else {
                            $row.append($cell);
                        }
                    }
                });
            });
        }

        function saveOrder(order) {
            $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_save_column_order',
                nonce: dfxprlAdmin.nonce,
                retreat_id: retreatId,
                order: order
            }).done(function(response) {
                if (!response.success) {
                    alert((response.data && response.data.message) || dfxprlAdmin.messages.columnOrderError);
                }
            }).fail(function() {
                alert(dfxprlAdmin.messages.columnOrderError);
            });
        }

        $headerRow.sortable({
            items: '> th[data-column]',
            handle: '.dfxprl-column-handle',
            axis: 'x',
            tolerance: 'pointer',
            placeholder: 'dfxprl-column-placeholder',
            helper: 'clone',
            start: function(e, ui) {
                ui.placeholder.width(ui.item.width()).html('&nbsp;');
                $table.addClass('dfxprl-reordering');
            },
            stop: function() {
                $table.removeClass('dfxprl-reordering');
            },
            update: function() {
                var order = currentOrder();
                applyOrderToRows(order);
                saveOrder(order);
                $reset.show();
            }
        });

        $reset.on('click', function() {
            $.post(dfxprlAdmin.ajaxurl, {
                action: 'dfxprl_save_column_order',
                nonce: dfxprlAdmin.nonce,
                retreat_id: retreatId
            }).done(function(response) {
                if (response.success) {
                    window.location.reload();
                } else {
                    alert((response.data && response.data.message) || dfxprlAdmin.messages.columnOrderError);
                }
            }).fail(function() {
                alert(dfxprlAdmin.messages.columnOrderError);
            });
        });
    });

})(jQuery);