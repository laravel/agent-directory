# The Integration Layer

How a Laravel agent gets tools from a third-party service — and why nothing in the
framework currently knows what that means.

Verified against installed source in `agents/daily-digest/vendor`
(`laravel/mcp`, `laravel/ai` 0.10.3).

---

## The problem

Connecting one MCP server — Linear — to one agent took fourteen lines across three
files, and every one of them was a decision the developer had to make alone.

```php
// routes/bot.php
Mcp::registerClient('linear', fn () => Client::web(config('services.linear.mcp_url'))
    ->withToken(fn () => config('services.linear.token')));

// config/services.php
'linear' => ['mcp_url' => env('LINEAR_MCP_URL'), 'token' => env('LINEAR_API_KEY')],

// app/Ai/Agents/DailyDigestAgent.php
return [...Cache::remember('linear-mcp-tools', now()->addDay(),
    fn () => Mcp::client('linear')->tools())];
```

The line count is not the problem. The problem is what you must already know to write it:

- That `Mcp::registerClient()` exists at all, and that `routes/bot.php` is required in
  every process, so it is a legitimate place to register it.
- That caching the tool list is safe *only* because a name-registered client serializes
  to `{"name":"linear"}` — undocumented behaviour in `Client::__serialize()`. Register the
  client any other way and the same three lines write your API key to the cache.
- That Linear publishes a read-only endpoint at a URL suffix, because there is no other
  way to stop an agent writing to the workspace.

None of that is written down. The safe path and the credential-leaking path are the same
length and look identical.

A fourth cost does not show up in the diff at all. The agent's instructions had to teach
the model Linear's own data model — what an identifier looks like, that *triage* is a
state, that the backlog is not progress. That is vendor knowledge, re-derived by hand in
every application that connects to Linear, and it took three correction rounds to get right.

---

## Solution A — Config-driven connections

*in `laravel/mcp` · ~40 lines · no new package*

Named MCP clients become config, like every other manager in the framework:
`database.connections`, `mail.mailers`, `filesystems.disks`.

```php
// config/mcp.php
'clients' => [
    'linear' => [
        'driver' => 'http',
        'url'    => env('LINEAR_MCP_URL', 'https://mcp.linear.app/mcp/readonly'),
        'token'  => env('LINEAR_API_KEY'),
    ],
],

// the agent, in full
public function tools(): iterable
{
    return Mcp::tools('linear');
}
```

`TransportFactory::fromRecipe()` already builds a client from exactly this array — it
ships today, used only during unserialization. Solution A is mostly **routing `config()`
into a builder the package already has**, plus a `Mcp::tools()` that caches and an
`mcp:tools` command to list and refresh.

Registered factories still win over config, so `Mcp::registerClient()` remains the escape
hatch for per-tenant tokens and runtime URLs — the same shape as `Storage::extend()`
alongside `filesystems.disks`.

| | |
|---|---|
| Removes | Wiring, caching, credential handling |
| Still yours | The URL and auth mechanism |
| Ongoing cost | None |
| Covers | Every MCP server, including internal ones |

---

## Solution B — Integration extensions

*new package: `laravel/integrations` · ~8 lines per vendor*

A package ships the vendor knowledge. An integration contributes three things, not one:
a connection, a curated tool set, and **an instruction fragment** describing how that
vendor's data model works.

```php
class DailyDigestAgent implements Agent, HasTools, HasExtensions
{
    public function extensions(): iterable
    {
        return ['linear' => Linear::readonly()->without('list_cycles')];
    }

    public function instructions(): Stringable|string
    {
        return view('instructions.daily-digest');  // policy only
    }
}
```

The mount key sets the tool namespace — `linear__list_issues` — so two workspaces can be
mounted side by side as `linear` and `linear_eu`. The consumer can drop or gate any single
contributed tool, which is what makes shipping a curated tool list safe rather than a
liability.

The instruction fragment is the part that earns the package. Vendor domain knowledge moves
into code maintained by people who know the vendor; the application's own prompt keeps only
policy — *last seven days, eight lines, no names*.

The differentiating feature is auth, and Laravel already ships it. Socialite holds per-user
OAuth tokens for GitHub, GitLab, Bitbucket, Slack and Google today:

```php
Github::forUser($user)->tools();   // token from Socialite, in your database
```

That is the honest answer to "why not just use Composio": same capability, and the tokens
never leave your own database.

| | |
|---|---|
| Removes | URL, auth shape, tool curation, vendor domain prompt |
| Still yours | The credential |
| Ongoing cost | Vendor drift, per integration, forever |
| Covers | The popular twenty |

---

## A and B are a stack, not a choice

B is built on A, the way Eloquent is built on the query builder. The real question is what
to build first, and whether B is worth its maintenance bill at all.

| | Today | A · Config | B · Extensions |
|---|---|---|---|
| Lines to connect Linear | 14, three files | 1, plus config | 1 |
| Credential safety | Developer's problem | Structural | Structural |
| Read-only is discoverable | No | No | Yes |
| Vendor domain knowledge | Re-derived per app | Re-derived per app | Shipped |
| Works for internal servers | Yes | Yes | Falls through to A |
| Maintenance bill | None | None | Per vendor, ongoing |

---

## Shared prerequisite — both solutions inherit these two bugs

**MCP tool names collide across servers.** `McpTool::name()` returns
`'mcp_tools_'.$tool->name` — a flat prefix with no client in it, and `ToolNameResolver`
does no deduplication. An agent given both Linear and GitHub gets two tools named
`mcp_tools_list_issues`, silently. The fix is a per-client prefix; it is breaking, so it
wants doing before adoption grows.

**MCP tools cannot require approval.** `McpTool` implements `Tool` but not `Approvable`,
so *"ask me before `create_issue` runs"* is unwritable. Today the only guardrail for a
write-capable server is pointing at a read-only URL and hoping. This is the change that
turns agents that read Linear into agents that can safely file a ticket.

Neither is large. Both are worth doing first, because A and B each make the collision more
likely by making multiple connections easy.

---

## Sequence

1. **Fix `McpTool`** — per-client name prefix, and implement `Approvable`. Small, breaking,
   and blocking for everything after it.
2. **Ship solution A** — `config/mcp.php` clients, `Mcp::tools()` with caching,
   `mcp:tools {client} --refresh` to list and invalidate. This is the tier that has to be
   good; most MCP servers are internal or long-tail and will never be in a manifest.
3. **Wire `ToolSearch` into the MCP path** — already built in `laravel/ai`, supported on
   Anthropic and OpenAI, currently unreachable from a client's tool list. Linear alone
   exposes around twenty-five tools; today all of them land in the prompt.
4. **Prototype solution B with three integrations** — Linear, GitHub, Slack. Base class plus
   properties, one scoping helper each, fixture-backed tests. Ship it and see whether anyone
   asks for the fourth before building for twenty.

### Explicitly out of scope

- A hosted credential broker. That is not a Composer package, it is Laravel Cloud. The
  package-shaped version is `forUser($user)` over Socialite.
- Hand-written tools per vendor instead of proxying MCP. That is Composio's entire business;
  we would have a volunteer and a backlog.
- Per-request toolsets, until someone needs per-user credentials — a `registerClient()`
  closure already covers it.

### The risk to price in

A curated tool list rots. When a vendor renames or removes a tool, the curation breaks
silently for every user. Solution B needs a scheduled job in its own repository that
re-fetches each server's tool list and opens an issue on drift. Without that, ship the
connections and skip the curation.

---

## Recommendation

Do the prerequisite and solution A now — they are small, they carry no ongoing cost, and
they make the credential-safe path the only path. Treat solution B as a bet on *instruction
fragments* rather than on tools, and take it only with the drift job funded. B without A is
a manifest bolted onto hand-wiring; B on top of A is eight lines per vendor.

---

*Prior art surveyed: eve connections & extensions, Pydantic AI toolsets, OpenAI Agents SDK,
Mastra, Vercel AI SDK, Composio, Arcade.*
