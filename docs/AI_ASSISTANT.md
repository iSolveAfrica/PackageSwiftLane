# AI customer chat

Swift Lane's own AI customer assistant. It uses Claude (Anthropic) and shares
nothing with any other product: its own tables, settings and library copy.

## What customers get

A "Chat with us" bubble on every page of the customer portal. It is on by
default and stays on unless an admin switches it off.

- It answers from the customer's **own** records: shipments, packages, the
  consolidation a package travels in, expected arrival, status history, bills,
  locker number and overseas warehouse addresses. Every lookup is filtered by
  the logged-in customer, so it cannot show anyone else's records.
- It answers general questions from the business information and the answers
  the team has taught it.
- It hands the chat to a person when the customer asks, is unhappy, reports a
  problem, needs something only staff can do, or when it is unsure. Staff
  reply in the same chat window and the customer sees it within seconds.
- With no API key, or if Claude cannot be reached, messages go straight to
  the team, so the channel never goes dark.

## How it learns

| Source | What happens |
| --- | --- |
| A staff reply in a handed-over chat | Turned into a general question and answer (personal details removed) and used from then on. With "wait for approval" set, it waits under *What it knows > Waiting for approval*. |
| A question it could not answer | Listed under *Questions to answer*. The answer typed there is used at once. |
| Thumbs up / down from customers | Counted against the answers each reply used. Answers with better ratings come first in the assistant's prompt. A thumbs down offers the customer a person. |
| *What it knows > Add an answer* | Used at once. |

## Staff page

Menu: **AI Customer Chat** (`swift_ai.php`), for every staff role except
drivers. The badge counts chats waiting for a person.

- **Overview**: on/off switch (admins), whether it can answer, the last
  problem, 30-day figures.
- **Conversations**: chats that need the team; reply, hand back to the
  assistant, or close.
- **What it knows**, **Questions to answer**: the knowledge list.
- **Try it**: ask as any customer; nothing is saved or sent.
- **Settings** (admins and super admins): API key, model, reply speed, name,
  first message, business information, learning mode, per-customer limit.

## Setup

1. Get an API key at console.anthropic.com (API keys).
2. Open **AI Customer Chat > Settings**, paste the key, click **Test connection**.
   (Or set `ANTHROPIC_API_KEY` in the server environment, which takes precedence.)
3. Fill in **Business information**: hours, addresses, phone and WhatsApp,
   rates, shipping times, payment methods, prohibited items.

Server requirements: PHP 8.1+, outbound HTTPS to `api.anthropic.com`, and the
`lib/swift_ai/` folder deployed (it holds the Anthropic PHP library and its own
autoloader; it is committed so no `composer install` is needed on the server).
Tables (`cdb_swiftai_*`) are created on first use.

To update the library: `cd lib/swift_ai && composer update --no-dev --prefer-dist`.

## Files

| File | Role |
| --- | --- |
| `helpers/swift_ai.php` | tables, settings, permissions, conversations, knowledge |
| `helpers/swift_ai_engine.php` | the Claude conversation, the customer-scoped tools, learning |
| `ajax/swift_ai/chat_ajax.php` | customer chat endpoint |
| `ajax/swift_ai/admin_ajax.php` | staff endpoint |
| `views/inc/swift_ai_widget.php`, `dataJs/swift_ai_widget.js` | the chat bubble (included from the footer) |
| `swift_ai.php`, `views/tools/swift_ai/swift_ai.php`, `dataJs/swift_ai_admin.js` | the staff page |
| `assets/css_main_swiftlane/css/swiftlane-ds.css` sections 24-25 | styles |
