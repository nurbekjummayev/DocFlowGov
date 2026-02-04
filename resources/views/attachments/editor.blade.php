<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $attachment->title }} - Document Editor</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html, body {
            height: 100%;
            overflow: hidden;
        }
        #editor-container {
            width: 100%;
            height: 100%;
        }
    </style>
</head>
<body>
    <div id="editor-container"></div>

    <script src="{{ $serverUrl }}/web-apps/apps/api/documents/api.js"></script>
    <script>
        // Configure the Section Creator plugin
        window.SectionCreatorConfig = {
            apiUrl: '{{ url("/api/attachments") }}',
            usersApiUrl: '{{ url("/api/users") }}',
            attachmentId: {{ $attachment->id }}
        };

        document.addEventListener('DOMContentLoaded', function() {
            const config = @json($editorConfig);

            // Plugin is mounted in ONLYOFFICE Docker container
            // User can access it via Plugins tab in the editor

            new DocsAPI.DocEditor('editor-container', config);

            // Listen for plugin config requests via postMessage
            window.addEventListener('message', function(event) {
                if (event.data && event.data.type === 'getSectionCreatorConfig') {
                    event.source.postMessage({
                        type: 'sectionCreatorConfig',
                        config: window.SectionCreatorConfig
                    }, '*');
                }
            });
        });
    </script>
</body>
</html>
