<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Property Search</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 0; background: #f5f5f5; color: #1b1b18; }
        .page { max-width: 960px; margin: 0 auto; padding: 24px; }
        .header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 24px; }
        .card { background: #fff; border: 1px solid #ddd; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,.06); padding: 20px; margin-bottom: 20px; }
        .button, .mic-button { display: inline-flex; align-items: center; justify-content: center; padding: 12px 18px; border-radius: 999px; border: 1px solid transparent; color: #fff; background: #1b1b18; text-decoration: none; cursor: pointer; font-weight: 600; }
        .mic-button { background: #f53003; }
        .button:hover, .mic-button:hover { opacity: .92; }
        textarea { width: 100%; min-height: 120px; padding: 14px; border: 1px solid #c8c8c8; border-radius: 12px; resize: vertical; font-size: 1rem; line-height: 1.6; }
        .section-title { font-size: 1.25rem; margin-bottom: 12px; }
        .small-text { color: #606060; font-size: .95rem; margin-top: 8px; }
        .result-list, .property-list { display: grid; gap: 16px; }
        .item-label { font-weight: 700; margin-right: 4px; }
        .meta-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; font-size: .95rem; color: #4b4b4b; }
        pre { white-space: pre-wrap; word-break: break-word; background: #f9f9f9; padding: 12px; border-radius: 10px; border: 1px solid #e0e0e0; overflow-x: auto; font-size: .92rem; }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <div>
                <h1>Property Search</h1>
                <p class="small-text">Enter a long paragraph describing the property, including location, asking price, and any other details. Use speech-to-text if you prefer.</p>
            </div>
            <a href="{{ route('properties.create') }}" class="button">Create new property</a>
        </div>

        <div class="card">
            <div class="section-title">Search with speech input</div>
            <form id="searchForm">
                <label for="searchQuery" class="small-text">Long search paragraph</label>
                <textarea id="searchQuery" placeholder="Try: 3 bedroom house in New Delhi with asking price around 1.2 crore"></textarea>
                <div class="meta-row">
                    <button type="button" id="searchMic" class="mic-button">🎙️ Use speech input</button>
                    <button type="submit" class="button">Search</button>
                </div>
                <div id="searchStatus" class="small-text"></div>
            </form>
            <div id="searchResults" style="margin-top:20px;"></div>
        </div>

        <div class="card">
            <div class="section-title">Saved properties</div>
            <div class="property-list">
                @forelse ($properties as $property)
                    <div>
                        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                            <strong>#{{ $property->id }} - {{ ucfirst($property->status) }}</strong>
                            <span style="color:#4b4b4b;">{{ $property->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="meta-row">
                            <span><strong>Address:</strong> {{ $property->address ?? 'Not available' }}</span>
                            <span><strong>Asking price:</strong> {{ $property->asking_price ? '₹'.number_format($property->asking_price,2) : 'Not available' }}</span>
                        </div>
                        @if ($property->city || $property->state || $property->country)
                            <div class="meta-row">
                                @if ($property->city)
                                    <span><strong>City:</strong> {{ $property->city }}</span>
                                @endif
                                @if ($property->state)
                                    <span><strong>State:</strong> {{ $property->state }}</span>
                                @endif
                                @if ($property->country)
                                    <span><strong>Country:</strong> {{ $property->country }}</span>
                                @endif
                            </div>
                        @endif
                        @if ($property->bedrooms !== null || $property->bathrooms !== null || $property->property_type)
                            <div class="meta-row">
                                @if ($property->bedrooms !== null)
                                    <span><strong>Bedrooms:</strong> {{ $property->bedrooms }}</span>
                                @endif
                                @if ($property->bathrooms !== null)
                                    <span><strong>Bathrooms:</strong> {{ $property->bathrooms }}</span>
                                @endif
                                @if ($property->property_type->value)
                                    <span><strong>Type:</strong> {{ ucfirst($property->property_type->value) }}</span>
                                @endif
                            </div>
                        @endif
                        @if ($property->name)
                            <div class="small-text"><strong>Name:</strong> {{ $property->name }}</div>
                        @endif
                        <div class="small-text"><strong>Raw input:</strong> {{ mb_strlen($property->raw_input) > 150 ? mb_substr($property->raw_input, 0, 150) . '...' : $property->raw_input }}</div>
                        <pre>{{ json_encode([
                            'name' => $property->name,
                            'address' => $property->address,
                            'city' => $property->city,
                            'state' => $property->state,
                            'country' => $property->country,
                            'bedrooms' => $property->bedrooms,
                            'bathrooms' => $property->bathrooms,
                            'property_type' => $property->property_type,
                            'price' => $property->price,
                            'asking_price' => $property->asking_price
                        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                @empty
                    <div>No properties found. Create your first property using the button above.</div>
                @endforelse
            </div>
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

        document.getElementById('searchMic').addEventListener('click', function() {
            startSpeechRecognition('searchQuery', 'searchStatus');
        });

        document.getElementById('searchForm').addEventListener('submit', async function(event) {
            event.preventDefault();
            const query = document.getElementById('searchQuery').value.trim();
            const resultsContainer = document.getElementById('searchResults');
            const status = document.getElementById('searchStatus');
            resultsContainer.innerHTML = '';

            if (!query) {
                status.textContent = 'Please enter a search paragraph first.';
                return;
            }

            status.textContent = 'Searching...';

            try {
                const response = await fetch('{{ route('properties.search') }}?q=' + encodeURIComponent(query), {
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) {
                    let errorMessage = 'Search request failed.';
                    const contentType = response.headers.get('content-type') || '';

                    if (contentType.includes('application/json')) {
                        const errorData = await response.json().catch(() => null);
                        if (errorData && errorData.message) {
                            errorMessage = errorData.message;
                        } else if (errorData && errorData.errors) {
                            errorMessage = Object.values(errorData.errors).flat().join(' ');
                        }
                    }

                    if (response.status === 429) {
                        const retryAfter = response.headers.get('Retry-After');
                        errorMessage = 'Too many searches. Please wait ' + (retryAfter ? retryAfter + ' seconds.' : 'a moment.') + ' and try again.';
                    }

                    throw new Error(errorMessage);
                }

                const data = await response.json();
                const results = data.results || [];

                if (!results.length) {
                    resultsContainer.innerHTML = '<div class="small-text">No matching results returned.</div>';
                    status.textContent = '';
                    return;
                }

                const listHtml = results.map(function(item) {
                    const title = item.name || item.address || item.raw_input || 'Property result';
                    return '<div class="card">' +
                        '<div style="font-weight:700; margin-bottom:8px;">' + title + '</div>' +
                        '<pre>' + escapeHtml(JSON.stringify(item, null, 2)) + '</pre>' +
                        '</div>';
                }).join('');

                resultsContainer.innerHTML = listHtml;
                status.textContent = 'Search complete.';
            } catch (error) {
                resultsContainer.innerHTML = '<div class="small-text">' + escapeHtml(error.message) + '</div>';
                status.textContent = 'Search failed.';
            }
        });

        function escapeHtml(text) {
            return String(text).replace(/[&<>"]+/g, function(match) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[match];
            });
        }
    </script>
</body>
</html>
