# Internal Chat

Menu: **People → Internal Chat** (`internal_chat.php`). The entry includes an unread badge on page loads. It is available to active employee-type roles (administrators, staff and employee/driver roles inherited through the app's role flags). Customer and agency/partner roles are excluded. Membership controls access to each conversation; administrator status does not bypass private conversation membership.

## Features

- Direct conversations between two employees. Starting another direct chat with the same employee opens the existing conversation.
- Named groups with up to 100 employees. The creator manages membership, renames, archives/reopens and transfers ownership. Other members can leave. The owner must transfer ownership before leaving. New members can read earlier history; removed members immediately lose future reads, sends and media access.
- Text messages (8,000 UTF-8 bytes), audio file uploads, microphone-recorded voice notes with preview/removal, and uploaded video clips. Enter sends text; Shift+Enter inserts a newline. Voice notes stop at three minutes or the upload cap. Recording requires browser microphone permission and a secure context (HTTPS, or localhost in development).
- Inline audio/video controls and authenticated playback/download URLs. Supports MP3, Ogg, WAV, M4A/AAC, WebM, MP4 and MOV containers as detected by PHP `finfo`. Voice/audio cap: 15 MB; video cap: 50 MB. Host/proxy limits can be smaller.
- Incremental polling every four seconds, slowed in background tabs with error backoff. Earlier messages load in pages of 60; long browser sessions retain a bounded number of DOM messages. This implementation uses HTTP polling rather than a WebSocket service.
- Unread counts and per-member read cursors. Send retries use the same client reference and return the original message ID, preventing duplicate messages after a lost response. Failed media uploads retain the browser draft for retry.
- Membership, rename and ownership changes create system messages plus an audit ledger. Archived groups remain readable but cannot receive messages until reopened.

“Video” here means uploaded clips. Live audio/video calls, external WhatsApp/SMS/email delivery, screen sharing, message editing and message deletion are outside this implementation.

## Deployment

1. Deploy PHP, CSS and JavaScript together. Navigation and routes are registered in the existing shell; the chat layout is responsive without replacing the surrounding application design.
2. Tables are initialized on the first authorized page visit, using `migrations/2026_11_30_internal_chat.sql`. If the app's DB user cannot create tables, apply that additive migration through the normal migration process. Repeated application preserves records. Missing/failed initialization displays a clear page state.
3. Media lives outside the website directory. Default: `dirname(CDP_ROOT) . '/private_internal_chat'`. Optionally define `CDP_INTERNAL_CHAT_DIR` to an absolute private directory in server configuration. The PHP worker needs read/write access there. The code refuses paths inside `CDP_ROOT`, including symlinks resolving into it. Do not expose the private directory through a web-server alias. New directories/files are created with 0700/0600 permissions. Include this directory and the chat tables in normal backups.
4. PHP needs PDO MySQL and `fileinfo`. For the full video cap, set `upload_max_filesize` to at least 50M and `post_max_size` above that (for example 60M); align nginx/Apache request-body and timeout settings. Test the host's real limits before rollout. Microphone access requires HTTPS.
5. Media is served only by `internal_chat_media.php`, which rechecks employee status and conversation membership. It supports single byte ranges, suffix ranges, HEAD and 416 responses for invalid ranges. Responses disable caching, set the detected media type and `nosniff`, and never accept a file path from the client.

Chat is stored in the application's database and private filesystem; it is not end-to-end encrypted. Removed/inactive users cannot fetch media, but a recipient may retain anything previously downloaded. No retention/deletion job runs automatically. A process crash after moving a file and before its DB commit can leave a private orphan file; ordinary application errors remove staged files. Any cleanup policy must compare stored keys with message records before deleting files.

## Security and behavior

The endpoint uses existing session authentication, CSRF validation for every POST, role checks, active-account checks and membership checks. Group owner changes are serialized under a conversation lock. All DB values are bound; the browser renders text with `textContent`. File names never become storage paths. MIME/size validation rejects executable/document uploads; media is never placed in a public uploads directory. The service limits each sender to 40 messages per minute. Polls/read acknowledgements are excluded from request telemetry and automatic activity noise. Customer support conversations and external messaging remain separate.

No notification is sent to external services. The directory shows active employees' names and IDs only. Chat content is visible only to current members; application/database administrators can still access stored data operationally.

## Validation

- `IC_TEST_DSN=... php tests/internal_chat/chat_db_test.php`: only runs against a disposable database named `ic_test*`. Covers schema replay, employee eligibility, directory filtering, direct-chat deduplication, idempotent sends, unread/read, nonmember denial, group ownership/transfer/revocation, archived sends, private-media authorization, older/incremental pagination, MIME/size rules and range validation. Run against isolated MariaDB 11.8.
- `php tests/internal_chat/render_fixture.php`: isolated page fixture; use argument `missing` for initialization failure. Serve the result with repository assets and scripts at `IC_FIXTURE_URL` (default `http://127.0.0.1:8126/index.html`). It does not load production authentication or query production data.
- `CHROMIUM_PATH=/usr/bin/chromium node tests/internal_chat/chat_browser.cjs`: requires Playwright. Tests direct text, escaped content, actual browser microphone capture with a synthetic microphone, preview/upload, group creation/settings, CSRF inclusion, phone layout and missing schema state. API responses are mocked; no messages are sent to employees during testing.
- Actual generated WebM voice and MP4 video files were checked with PHP `finfo` and the media validator.
- PHP/JS syntax, repository AJAX guard audit and route checks are included in final local verification.

Authenticated production sessions, real host upload limits, private storage permissions and cross-browser playback still need staging verification. This work does not deploy hosting or send employee messages as part of implementation.
