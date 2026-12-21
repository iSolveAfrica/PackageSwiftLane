# AI Assistant

A chat page (`ai_assistant.php`, in the side menu under Dashboard) where people ask
questions about the system and get answers drawn from the records their role can see.

## Setting it up

Tools > AI Assistant (`ai_assistant_settings.php`), super admins only:

1. Pick the provider: **Claude (Anthropic)**, **OpenAI** or **OpenRouter**.
2. Paste that provider's API key. It is stored in `cdb_ai_settings` and the page only ever shows a masked form.
3. Pick the model. Suggestions are listed (Claude: `claude-opus-5-5` default, `claude-sonnet-5-5`,
   `claude-haiku-5-5`, `claude-fable-5-1`); **Load Models** fetches the provider's live list, and any id can be typed.
4. **Test Connection**, tick **Switch the assistant on**, **Save**.

Options: who can use it (everyone, or staff only), thinking effort (Claude), lookups per question,
whether the assistant may suggest pages, and house rules added to every conversation.

Tables are created on first use (`cdb_ai_settings`, `cdb_ai_conversations`, `cdb_ai_messages`,
`cdb_ai_questions`, `cdb_ai_knowledge`, `cdb_ai_page_ideas`); the database user needs CREATE once.
The server needs the PHP curl extension and outbound HTTPS to the provider.
`config/config.php` may define `CDP_AI_CLAUDE_URL`, `CDP_AI_OPENAI_URL` or `CDP_AI_OPENROUTER_URL`
to send requests through a gateway.

## What it can see

The model answers by calling read-only tools (`helpers/ai_assistant_tools.php`). Every tool applies
the asking user's permissions and scope on the server, the same way the list pages do:

| Role | Sees |
| --- | --- |
| Staff / admin / super admin | every record, in each area their list permission opens |
| Agency | records of their branch |
| Driver | records assigned to them |
| Customer | their own shipments, packages, pickups, pre-alerts and bills |

Tools: overview counts, counts grouped by status / day / month / branch / driver / customer / mode /
payment, record lists, one record with its tracking history, change log and consolidation, issues
(problem statuses, not moving, unpaid), the activity log (own actions only without Activity Logs
permission), finance totals, customer search (staff), the pages the user can open, and statuses.
The assistant cannot change data.

## Learning

- Every question is logged with the areas it touched (`cdb_ai_questions`). Administrators see the
  totals, areas, roles, recent and unanswered questions on the settings page.
- **What The Assistant Knows**: facts administrators add (or tell the assistant to remember in a chat)
  go into every conversation.
- **Suggested Pages**: the assistant files a page idea when a question has no good page; **Analyse
  Questions** asks the model to group recent questions into themes and propose new pages. Repeated
  ideas collect votes; each can be marked New / Planned / Built / Dismissed.

## Models for each job

Typed chat uses the main provider and model. In **AI centre › Settings & voice › Models for each job**
any of these can have its own provider and model (`cdp_aiRoute()` in `helpers/ai_assistant.php`):

| Job | Setting keys | Used by |
|---|---|---|
| Voice conversations | `route_voice_provider`, `route_voice_model` | spoken questions (`chat_ajax.php` with `voice=1`) |
| Page pop-up | `route_page_provider`, `route_page_model` | the AI button on any page (`scope=page`) |
| Writing and background jobs | `route_tasks_provider`, `route_tasks_model` | every `cdp_aiComplete()` call that names no provider (drafts, summaries, SMS and email text, analysis) |

Empty means "same as main". A job whose provider has no key saved falls back to the main model, so
nothing breaks while a key is missing. All provider keys are shown on the settings form for this reason.
OpenAI reasoning models (gpt-5, o-series) now receive the thinking-effort setting.

## Voice (speak to it, hear it answer)

Every AI chat has a microphone, a full-screen voice mode and a Listen button (`dataJs/sl/voice.js`,
`ajax/sl/voice_ajax.php`, `helpers/voice_engine.php`, `helpers/voice_presets.php`).

- **Who speaks** (`voice_tts`): ElevenLabs (most human; `key_elevenlabs`, `voice_el_model`, and the voice
  ids for Woman and Man in `voice_el_woman` / `voice_el_man`, picked with *Load my ElevenLabs voices*),
  OpenAI (`voice_tts_model`, gpt-4o-mini-tts follows the accent and tone instructions), or the browser.
  *Automatic* (the default) uses ElevenLabs as soon as its key is saved, else OpenAI, else the browser.
- **Both side by side**: with both keys saved, ElevenLabs and OpenAI are both available. *Compare voices*
  on the settings form reads the same words with each (using the form's choices before saving) and shows
  how long each took to the first sound. In any chat, each person can switch between them in
  Voice & tone › Voice service (kept on their device; sent as `engine` with each speak request).
- **One seamless take**: the whole answer is sent to the voice service once and its sound is streamed back
  as raw 24 kHz audio (`format=pcm`), relayed by PHP as it arrives and queued sample-exact in Web Audio.
  The answer is spoken with natural flow, with no breaks between sentences, and starts after about 0.2 s
  of sound has arrived. Browsers without streaming fall back to sentence-by-sentence mp3; if the service
  fails, the browser's voice reads on from where it stopped.
- **What is read**: Markdown is turned into plain speech; anything after "Details on screen:" is left on
  screen and replaced by "The details are on your screen."
- **Pronunciations** (`voice_lexicon`): one `word = say it like this` a line, applied before any voice
  speaks; the words are also given to the listening service as expected vocabulary.
- **Who listens** (`voice_stt`): *Fastest* uses the browser's recognition and the service only where the
  browser cannot (iPhone, Firefox); *Most accurate* sends every spoken turn to the service (best with
  Ghanaian accents and names, about a second slower); or the browser only. The service is OpenAI
  (`voice_stt_model`) or ElevenLabs Scribe (`voice_stt_engine`).
- **Turn taking**: a finished phrase is sent after a 0.65 s pause (1.25 s while words are still being
  heard). After the answer is spoken, listening restarts at once. Silence does not end the conversation:
  it keeps listening for three rounds before it pauses.
- **Interrupting**: on a computer, start talking while it speaks and it stops and listens. On a phone,
  tap the S.
- **Phones**: sound is unlocked in the tap that starts voice mode (and on iPhone it plays even with the
  ringer switch off); Android listens one sentence at a time; iPhone recordings keep their real format.
- **Spoken answers**: a spoken question gets a short conversational reply and is told the words may be
  misheard. Spoken turns use `voice_effort` (default `low`) and at most 6 tool rounds.
