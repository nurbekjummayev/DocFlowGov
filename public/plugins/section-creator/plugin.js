/**
 * ONLYOFFICE Section Creator Plugin
 *
 * Allows users to select text and create a "Section" (task) that is:
 * 1. Saved to the Laravel backend with bookmark references
 * 2. Assigned to specific users with deadlines
 * 3. Highlighted in the document
 */

(function(window, undefined) {
    'use strict';

    // Default configuration
    var BASE_URL = 'http://docflowgov.test';

    window.SectionCreatorConfig = {
        baseUrl: BASE_URL,
        apiUrl: BASE_URL + '/api/attachments',
        usersApiUrl: BASE_URL + '/api/users',
        attachmentId: null
    };

    // Store users data and selected users
    var usersData = [];
    var selectedUserIds = [];

    window.Asc.plugin.init = function(text) {
        var self = this;
        this.selectedText = text;

        // Try to get attachmentId from documentId
        // Document key format: {attachmentId}_{hash}
        try {
            var pluginInfo = window.Asc.plugin.info;
            console.log('=== ONLYOFFICE Plugin Info ===');

            // documentId contains the key in format: {id}_{hash}
            var documentId = pluginInfo ? pluginInfo.documentId : null;
            console.log('Document ID:', documentId);

            // Extract attachmentId from documentId (format: {id}_{hash})
            if (documentId) {
                var parts = documentId.split('_');
                if (parts.length >= 2) {
                    var attachmentId = parseInt(parts[0], 10);
                    if (!isNaN(attachmentId) && attachmentId > 0) {
                        window.SectionCreatorConfig.attachmentId = attachmentId;
                        console.log('Extracted attachmentId:', attachmentId);
                    }
                }
            }
        } catch (e) {
            console.log('Could not get plugin data:', e);
        }

        console.log('Final SectionCreatorConfig:', window.SectionCreatorConfig);

        // If attachmentId is still not set, try to get document info via API
        if (!window.SectionCreatorConfig.attachmentId) {
            self.getDocumentKeyFromApi();
        }

        // Update the preview
        var previewEl = document.getElementById('selectedTextPreview');
        if (previewEl) {
            if (text && text.trim() !== '') {
                previewEl.textContent = text;
                previewEl.classList.remove('empty');
            } else {
                previewEl.textContent = 'Matn tanlanmagan...';
                previewEl.classList.add('empty');
            }
        }

        // Set minimum date for deadline (today)
        var deadlineInput = document.getElementById('deadline');
        if (deadlineInput) {
            var today = new Date().toISOString().split('T')[0];
            deadlineInput.setAttribute('min', today);
        }

        // Clear messages
        this.hideMessages();

        // Load users for selection
        this.loadUsers();
    };

    window.Asc.plugin.loadUsers = function() {
        var self = this;
        var config = window.SectionCreatorConfig;
        var container = document.getElementById('userSelectContainer');

        fetch(config.usersApiUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('Failed to load users');
            }
            return response.json();
        })
        .then(function(data) {
            usersData = data.users || [];
            self.renderUserList();
        })
        .catch(function(error) {
            console.error('Error loading users:', error);
            if (container) {
                container.innerHTML = '<div style="padding: 12px; color: #999;">Foydalanuvchilarni yuklashda xatolik</div>';
                container.classList.remove('loading');
            }
        });
    };

    window.Asc.plugin.renderUserList = function() {
        var self = this;
        var container = document.getElementById('userSelectContainer');

        if (!container) return;

        container.classList.remove('loading');

        if (usersData.length === 0) {
            container.innerHTML = '<div style="padding: 12px; color: #999;">Foydalanuvchilar topilmadi</div>';
            return;
        }

        var html = '';
        usersData.forEach(function(user) {
            var isSelected = selectedUserIds.indexOf(user.id) !== -1;
            html += '<label class="user-option' + (isSelected ? ' selected' : '') + '" data-user-id="' + user.id + '">';
            html += '<input type="checkbox" ' + (isSelected ? 'checked' : '') + ' data-user-id="' + user.id + '">';
            html += '<div class="user-info">';
            html += '<div class="user-name">' + self.escapeHtml(user.name) + '</div>';
            html += '<div class="user-email">' + self.escapeHtml(user.email) + '</div>';
            html += '</div>';
            html += '</label>';
        });

        container.innerHTML = html;

        // Add event listeners
        container.querySelectorAll('.user-option').forEach(function(option) {
            option.addEventListener('click', function(e) {
                if (e.target.tagName !== 'INPUT') {
                    var checkbox = this.querySelector('input[type="checkbox"]');
                    checkbox.checked = !checkbox.checked;
                }

                var userId = parseInt(this.getAttribute('data-user-id'));
                var checkbox = this.querySelector('input[type="checkbox"]');

                if (checkbox.checked) {
                    if (selectedUserIds.indexOf(userId) === -1) {
                        selectedUserIds.push(userId);
                    }
                    this.classList.add('selected');
                } else {
                    var idx = selectedUserIds.indexOf(userId);
                    if (idx !== -1) {
                        selectedUserIds.splice(idx, 1);
                    }
                    this.classList.remove('selected');
                }

                self.updateSelectedUsersTags();
            });
        });
    };

    window.Asc.plugin.updateSelectedUsersTags = function() {
        var self = this;
        var container = document.getElementById('selectedUsers');

        if (!container) return;

        if (selectedUserIds.length === 0) {
            container.innerHTML = '';
            return;
        }

        var html = '';
        selectedUserIds.forEach(function(userId) {
            var user = usersData.find(function(u) { return u.id === userId; });
            if (user) {
                html += '<span class="selected-user-tag" data-user-id="' + user.id + '">';
                html += self.escapeHtml(user.name);
                html += '<span class="remove-user">&times;</span>';
                html += '</span>';
            }
        });

        container.innerHTML = html;

        // Add remove listeners
        container.querySelectorAll('.remove-user').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var tag = this.parentElement;
                var userId = parseInt(tag.getAttribute('data-user-id'));

                var idx = selectedUserIds.indexOf(userId);
                if (idx !== -1) {
                    selectedUserIds.splice(idx, 1);
                }

                // Uncheck in list
                var checkbox = document.querySelector('.user-option[data-user-id="' + userId + '"]');
                if (checkbox) {
                    checkbox.classList.remove('selected');
                    checkbox.querySelector('input[type="checkbox"]').checked = false;
                }

                self.updateSelectedUsersTags();
            });
        });
    };

    window.Asc.plugin.escapeHtml = function(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    window.Asc.plugin.hideMessages = function() {
        var errorEl = document.getElementById('errorMessage');
        var successEl = document.getElementById('successMessage');
        if (errorEl) errorEl.style.display = 'none';
        if (successEl) successEl.style.display = 'none';
    };

    window.Asc.plugin.showError = function(message) {
        var errorEl = document.getElementById('errorMessage');
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.style.display = 'block';
        }
    };

    window.Asc.plugin.showSuccess = function(message) {
        var successEl = document.getElementById('successMessage');
        if (successEl) {
            successEl.textContent = message;
            successEl.style.display = 'block';
        }
    };

    window.Asc.plugin.button = function(id) {
        if (id === 0) {
            this.createSection();
        } else {
            this.executeCommand("close", "");
        }
    };

    window.Asc.plugin.createSection = function() {
        var self = this;
        var selectedText = this.selectedText;

        // Get form values
        var titleInput = document.getElementById('sectionTitle');
        var descriptionInput = document.getElementById('sectionDescription');
        var deadlineInput = document.getElementById('deadline');

        var title = titleInput ? titleInput.value.trim() : '';
        var description = descriptionInput ? descriptionInput.value.trim() : '';
        var deadline = deadlineInput ? deadlineInput.value : '';

        if (!selectedText || selectedText.trim() === '') {
            this.showError('Iltimos, avval matn tanlang');
            return;
        }

        var config = window.SectionCreatorConfig;
        if (!config.attachmentId) {
            this.showError('Attachment ID sozlanmagan');
            return;
        }

        var apiUrl = config.apiUrl + '/' + config.attachmentId + '/sections';

        var requestBody = {
            selected_text: selectedText,
            title: title || null,
            description: description || null,
            deadline: deadline || null,
            assignee_ids: selectedUserIds.length > 0 ? selectedUserIds : null
        };

        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(requestBody)
        })
        .then(function(response) {
            if (!response.ok) {
                return response.json().then(function(data) {
                    throw new Error(data.message || 'API xatosi: ' + response.status);
                });
            }
            return response.json();
        })
        .then(function(data) {
            if (data.success && data.section) {
                var assigneeCount = selectedUserIds.length;
                var message = 'Topshiriq muvaffaqiyatli yaratildi!';
                if (assigneeCount > 0) {
                    message += ' (' + assigneeCount + ' ta bajaruvchiga tayinlandi)';
                }
                self.showSuccess(message);
                self.applyHighlightAndBookmarks(data.section);
            } else {
                self.showError('Topshiriq yaratib bo\'lmadi: ' + (data.message || 'Noma\'lum xato'));
            }
        })
        .catch(function(error) {
            console.error('Error creating section:', error);
            self.showError('Xatolik: ' + error.message);
        });
    };

    window.Asc.plugin.applyHighlightAndBookmarks = function(section) {
        var self = this;

        Asc.scope.sectionId = section.id;
        Asc.scope.sectionTitle = section.title || 'Section ' + section.id;
        Asc.scope.bookmarkStart = section.bookmark_start;

        this.callCommand(function() {
            var oDocument = Api.GetDocument();
            var oRange = oDocument.GetRangeBySelect();

            if (!oRange) {
                return { error: 'No selection range' };
            }

            var sectionId = Asc.scope.sectionId;
            var sectionTitle = Asc.scope.sectionTitle;
            var bookmarkName = Asc.scope.bookmarkStart;

            // Method 1: Apply yellow highlight to selected text
            var oTextPr = oRange.GetTextPr();
            oTextPr.SetHighlight("yellow");
            oRange.SetTextPr(oTextPr);

            // Method 2: Add bookmark for identification
            try {
                oRange.AddBookmark(bookmarkName);
            } catch (e) {
                // Bookmark might not work in all cases
            }

            // Method 3: Try to wrap in Content Control (for better tracking)
            try {
                var oCCProps = {
                    "Id": sectionId,
                    "Tag": "SECTION_" + sectionId,
                    "Lock": 0, // Allow editing
                    "Alias": sectionTitle
                };

                // Get paragraphs in selection and wrap
                var aParagraphs = oRange.GetAllParagraphs();
                if (aParagraphs && aParagraphs.length > 0) {
                    // Add content control to first paragraph
                    var oCC = Api.CreateBlockLvlSdt();
                    if (oCC) {
                        oCC.SetTag("SECTION_" + sectionId);
                        oCC.SetAlias(sectionTitle);
                    }
                }
            } catch (e) {
                // Content Control might not be available in all versions
                console.log('Content Control not added:', e);
            }

            return { success: true, sectionId: sectionId };
        },
        true,
        false,
        function(result) {
            console.log('Section created and marked:', result);
            setTimeout(function() {
                self.executeCommand("close", "");
            }, 1500);
        });
    };

    window.Asc.plugin.getDocumentKeyFromApi = function() {
        var self = this;

        // Use OnlyOffice API to get document info
        this.executeMethod('GetFileInfo', null, function(fileInfo) {
            console.log('FileInfo from API:', fileInfo);

            if (fileInfo && fileInfo.key) {
                var parts = fileInfo.key.split('_');
                if (parts.length >= 2) {
                    var attachmentId = parseInt(parts[0], 10);
                    if (!isNaN(attachmentId) && attachmentId > 0) {
                        window.SectionCreatorConfig.attachmentId = attachmentId;
                        console.log('Got attachmentId from FileInfo:', attachmentId);
                    }
                }
            }

            // If still no attachmentId, try postMessage as last resort
            if (!window.SectionCreatorConfig.attachmentId) {
                self.requestConfigFromParent();
            }
        });
    };

    window.Asc.plugin.requestConfigFromParent = function() {
        // Try to get config via postMessage from parent window
        window.addEventListener('message', function(event) {
            if (event.data && event.data.type === 'sectionCreatorConfig') {
                console.log('Received config from parent:', event.data.config);
                var config = event.data.config;
                if (config.attachmentId) {
                    window.SectionCreatorConfig.attachmentId = config.attachmentId;
                }
                if (config.apiUrl) {
                    window.SectionCreatorConfig.apiUrl = config.apiUrl;
                }
                if (config.usersApiUrl) {
                    window.SectionCreatorConfig.usersApiUrl = config.usersApiUrl;
                }
                console.log('Updated SectionCreatorConfig:', window.SectionCreatorConfig);
            }
        });

        // Request config from parent
        try {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({ type: 'getSectionCreatorConfig' }, '*');
            }
        } catch (e) {
            console.log('Could not send postMessage to parent:', e);
        }
    };

    window.Asc.plugin.onExternalMouseUp = function() {
        // Optional: handle mouse up events
    };

})(window);
