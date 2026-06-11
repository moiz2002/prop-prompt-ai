<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create Property</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 0; background: #f5f5f5; color: #1b1b18; }
        .page { max-width: 720px; margin: 0 auto; padding: 24px; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,.06); padding: 24px; }
        .header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 20px; }
        .button, .mic-button { display: inline-flex; align-items: center; justify-content: center; padding: 12px 18px; border-radius: 999px; border: 1px solid transparent; color: #fff; background: #1b1b18; text-decoration: none; cursor: pointer; font-weight: 600; }
        .mic-button { background: #f53003; }
        textarea { width: 100%; min-height: 180px; padding: 14px; border: 1px solid #c8c8c8; border-radius: 12px; resize: vertical; font-size: 1rem; line-height: 1.6; }
        .section-title { font-size: 1.25rem; margin-bottom: 14px; }
        .small-text { color: #606060; font-size: .95rem; margin-top: 12px; }
        .meta-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .message { margin-top: 18px; padding: 14px; border-radius: 12px; background: #eef3ff; border: 1px solid #c1d4ff; color: #0f1f47; }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <div>
                <h1>Create Property</h1>
                <p class="small-text">Enter the asking price, location, or any details you have. You can also use speech-to-text directly in the box.</p>
            </div>
            <a href="{{ route('properties.index') }}" class="button">Back to properties</a>
        </div>

        <div class="card">
            <div class="section-title">Property input</div>
            <form id="createForm">
                <label for="rawInput" class="small-text">Describe the property</label>
                <textarea id="rawInput" name="raw_input" placeholder="Example: 2 bed apartment in Manhattan, asking price 2.5 million, close to metro station"></textarea>
                <div class="meta-row">
                    <button type="button" id="inputMic" class="mic-button">🎙️ Use speech input</button>
                    <button type="submit" class="button">Submit</button>
                </div>
                <div id="createStatus" class="small-text"></div>
            </form>
            <div id="createMessage" class="message" style="display:none;"></div>
        </div>
    </div>

    <script>
        function startSpeechRecognition(fieldId, statusId) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const status = document.getElementById(statusId);
            const field = document.getElementById(fieldId);

            if (!SpeechRecognition) {
                status.textContent = 'Speech recognition is not supported in this browser.';
                return;
            }

            const recognition = new SpeechRecognition();
            recognition.lang = 'en-US';
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            recognition.onstart = function() {
                status.textContent = 'Listening... Please speak now.';
            };

            recognition.onresult = function(event) {
                const transcript = event.results[0][0].transcript;
                field.value = field.value ? field.value.trim() + ' ' + transcript : transcript;
                status.textContent = 'Text captured successfully.';
            };

            recognition.onerror = function(event) {
                status.textContent = 'Speech recognition error: ' + event.error;
            };

            recognition.onend = function() {
                if (status.textContent === 'Listening... Please speak now.') {
                    status.textContent = 'Listening ended without recognition.';
                }
            };

            recognition.start();
        }

        document.getElementById('inputMic').addEventListener('click', function() {
            startSpeechRecognition('rawInput', 'createStatus');
        });

        document.getElementById('createForm').addEventListener('submit', async function(event) {
            event.preventDefault();
            const inputField = document.getElementById('rawInput');
            const status = document.getElementById('createStatus');
            const message = document.getElementById('createMessage');
            const rawInput = inputField.value.trim();

            message.style.display = 'none';
            status.textContent = '';

            if (!rawInput) {
                status.textContent = 'Please enter the property details first.';
                return;
            }

            status.textContent = 'Submitting...';

            try {
                const response = await fetch('{{ route('properties.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ raw_input: rawInput }),
                });

                let payload = null;
                try { payload = await response.json(); } catch (e) { payload = null; }

                if (!response.ok) {
                    const errorMsg = payload && payload.message ? payload.message : 'Submission failed.';
                    throw new Error(errorMsg);
                }

                const jobId = payload && payload.job_id ? payload.job_id : null;
                message.style.display = 'block';
                message.textContent = payload && payload.message ? payload.message : 'Property request submitted.';
                status.textContent = 'Submitted — waiting for AI to finish...';
                inputField.value = '';

                if (!jobId) {
                    status.textContent = 'No job id returned; refresh the page to check status later.';
                    return;
                }

                // Poll status endpoint until completed/failed
                const pollStatus = async (jobId, attempts = 40, intervalMs = 2000) => {
                    for (let i = 0; i < attempts; i++) {
                        try {
                            const res = await fetch('/properties/status/' + encodeURIComponent(jobId), {
                                headers: { 'Accept': 'application/json' }
                            });

                            if (!res.ok) {
                                const ct = res.headers.get('content-type') || '';
                                let errMsg = 'Status check failed.';
                                if (ct.includes('application/json')) {
                                    const err = await res.json().catch(() => null);
                                    if (err && err.message) errMsg = err.message;
                                }
                                throw new Error(errMsg);
                            }

                            const body = await res.json();
                            if (body.status === 'completed' && body.property) {
                                status.textContent = 'Processing completed.';
                                // Show the property details in the message container
                                message.innerHTML = '';
                                const container = document.createElement('div');
                                container.className = 'card';
                                const title = document.createElement('div');
                                title.style.fontWeight = '700';
                                title.style.marginBottom = '8px';
                                title.textContent = body.property.name || body.property.address || 'Property result';
                                const pre = document.createElement('pre');
                                pre.textContent = JSON.stringify(body.property, null, 2);
                                container.appendChild(title);
                                container.appendChild(pre);
                                message.appendChild(container);
                                return;
                            }

                            if (body.status === 'failed') {
                                status.textContent = 'Processing failed.';
                                message.textContent = 'AI processing failed for this property.';
                                return;
                            }

                            // still processing, wait
                        } catch (err) {
                            status.textContent = 'Status check error: ' + err.message;
                        }

                        await new Promise(r => setTimeout(r, intervalMs));
                    }

                    status.textContent = 'Timed out waiting for AI. Check back later.';
                };

                pollStatus(jobId);

            } catch (error) {
                status.textContent = 'Error: ' + error.message;
                message.style.display = 'block';
                message.textContent = error.message;
            }
        });
    </script>
</body>
</html>
