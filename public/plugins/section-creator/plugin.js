/**
 * ONLYOFFICE Section Creator Plugin
 *
 * Allows users to select text and create a "Section" that is:
 * 1. Saved to the Laravel backend with bookmark references
 * 2. Highlighted in the document
 * 3. Marked with bookmarks for future reference
 */

(function(window, undefined) {
    'use strict';

    // Plugin configuration - will be set from editor.blade.php
    window.SectionCreatorConfig = window.SectionCreatorConfig || {
        apiUrl: '/api/attachments',
        attachmentId: null
    };

    window.Asc.plugin.init = function(text) {
        // 'text' contains the selected text when plugin is triggered
        // We store it for use when button is clicked
        this.selectedText = text;
    };

    window.Asc.plugin.button = function(id) {
        // id = 0 means "Create Section" button (primary)
        // id = -1 or 1 means "Cancel" button
        if (id === 0) {
            this.createSection();
        } else {
            this.executeCommand("close", "");
        }
    };

    window.Asc.plugin.createSection = function() {
        var self = this;
        var selectedText = this.selectedText;

        if (!selectedText || selectedText.trim() === '') {
            console.warn('No text selected');
            this.executeCommand("close", "");
            return;
        }

        var config = window.SectionCreatorConfig;
        if (!config.attachmentId) {
            console.error('Attachment ID not configured');
            this.executeCommand("close", "");
            return;
        }

        // Send selected text to Laravel API
        var apiUrl = config.apiUrl + '/' + config.attachmentId + '/sections';

        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                selected_text: selectedText
            })
        })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('API request failed: ' + response.status);
            }
            return response.json();
        })
        .then(function(data) {
            if (data.success && data.section) {
                // Apply highlighting and bookmarks to the selection
                self.applyHighlightAndBookmarks(data.section);
            } else {
                console.error('Failed to create section:', data);
                self.executeCommand("close", "");
            }
        })
        .catch(function(error) {
            console.error('Error creating section:', error);
            self.executeCommand("close", "");
        });
    };

    window.Asc.plugin.applyHighlightAndBookmarks = function(section) {
        var self = this;

        // Use ONLYOFFICE API to:
        // 1. Add bookmark at selection start
        // 2. Highlight the selection
        // 3. Add bookmark at selection end

        // Execute command to add bookmarks and highlight
        // We use callCommand to execute code in the document context
        this.callCommand(function() {
            var oDocument = Api.GetDocument();
            var oRange = oDocument.GetRangeBySelect();

            if (!oRange) {
                return { error: 'No selection range' };
            }

            // Get the section data passed from outer scope
            var sectionId = Asc.scope.sectionId;
            var bookmarkStart = Asc.scope.bookmarkStart;
            var bookmarkEnd = Asc.scope.bookmarkEnd;
            var highlightColor = Asc.scope.highlightColor;

            // Add highlight to selected text (yellow background)
            var oTextPr = oRange.GetTextPr();
            oTextPr.SetHighlight(highlightColor);
            oRange.SetTextPr(oTextPr);

            // Add bookmarks (ONLYOFFICE uses different bookmark API)
            // Note: Bookmarks in ONLYOFFICE work differently - we add a comment instead
            // as a more visible marker, or use the Range bookmark method

            try {
                // Try to add bookmark to the range
                oRange.AddBookmark(bookmarkStart);
            } catch (e) {
                // Bookmarks might not be fully supported in all modes
                console.log('Bookmark not added:', e);
            }

            return { success: true, sectionId: sectionId };
        },
        true, // isCalcRecursive
        false, // isNoRecursiveCall
        function(result) {
            // Callback after command execution
            console.log('Section created and marked:', result);
            self.executeCommand("close", "");
        },
        // Pass data to the command scope
        {
            sectionId: section.id,
            bookmarkStart: section.bookmark_start,
            bookmarkEnd: section.bookmark_end,
            highlightColor: section.highlight_color || '#FFFF00'
        });
    };

    // Called when plugin window is closed
    window.Asc.plugin.onExternalMouseUp = function() {
        // Optional: handle mouse up events
    };

})(window);
