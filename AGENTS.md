# Laravel Agent Directory

This repository is the source of truth for [agents.laravel.com](https://agents.laravel.com).
It holds one file that matters: **`agents.json`**, the manifest.
`schema/directory-v1.json` describes its shape — the manifest's `$schema` key
points at it by relative path, so your editor validates against the copy in your
own checkout — and the Pest suite in `tests/` checks it.

The site imports the manifest and renders it. Nothing else here is rendered,
and nothing is entered into the site by hand. An agent appears on the site when,
and only when, it appears in `agents.json`.

## Add an agent

Work through these in order. Each ends on something you can check.

### 1. Pick a slug

Lowercase, hyphenated, unique across the file: `waypoint`, `city-break`. It
becomes the public URL — `agents.laravel.com/agents/waypoint` — so choose one
you are willing to keep. Step 5 confirms nothing else claims it.

### 2. Pick a category

The set starts small and grows only when it has to:

| Slug       | For agents that                        |
| ---------- | -------------------------------------- |
| `planning` | turn a goal into steps you can act on  |

Use an existing slug wherever the agent honestly fits. A `category` that is not
in the manifest's `categories` array makes the import **skip the agent in
silence** — no error, the listing simply never appears. This is the most common
reason a merged entry does not show up.

Add a new category in the same pull request only when the agent genuinely does
not belong under any existing one, and the category clears both bars:

- **Three, not one.** Name three agents you would expect to find there that
  nobody would file anywhere else. Fewer than three is a tag, not a category.
- **A verb, not a domain.** Categories sort by what an agent does — `planning`,
  `research`, `support`. `travel` and `finance` sort by subject instead, and an
  agent then belongs in two places at once. Subject belongs in the tagline.

A new category takes a `slug`, a `name`, a `description` in the same voice as
the others, and the next free `position`. Say in the pull request why the
existing set could not hold the agent — that is the part a reviewer weighs. A
category holding a single agent reads as a mistake on the site, so when in
doubt, file under `planning` and let the second and third agent argue for the
split.

### 3. Pick integrations

Zero or more, from this closed set:

`slack`, `telegram`

List what the agent actually talks to, not what it could be wired to. These
render as a row of small glyphs on the card. An agent that reaches neither
surface leaves the array out entirely — that is a normal entry, not a lesser
one.

An unrecognised slug is dropped and the rest of the entry still imports, so a
typo costs you one glyph rather than the listing. Introducing a genuinely new
integration needs a matching glyph in the site's codebase — open an issue.

### 4. Write the entry

Append an object to the `agents` array:

```json
{
    "slug": "waypoint",
    "name": "Waypoint",
    "category": "planning",
    "tagline": "Give it a city and your dates. It sends back a day-by-day plan you can push around until it fits.",
    "description": "Waypoint takes a destination, some dates, and a budget, then builds each day around opening hours and the travel time between stops — so the itinerary it hands you is one you can actually walk.\n\nIt books nothing and spends nothing. Every suggestion is a link you follow yourself.",
    "author": { "name": "Sofia Almeida", "handle": "sofialmeida" },
    "repository": "https://github.com/sofialmeida/waypoint",
    "documentation": "https://waypoint.dev/docs",
    "install": "composer require sofialmeida/waypoint",
    "integrations": ["slack", "telegram"],
    "published_at": "2026-08-20"
}
```

| Field           | Required | Notes                                                                                       |
| --------------- | -------- | ------------------------------------------------------------------------------------------- |
| `slug`          | yes      | Lowercase, hyphenated, unique. Becomes the URL.                                              |
| `name`          | yes      | Display name. Title case, no tagline bolted on.                                              |
| `category`      | yes      | One slug from the table above.                                                               |
| `tagline`       | yes      | One sentence. Clamped to two lines on the card — keep it under ~140 characters.              |
| `description`   | no       | The detail page copy. Plain text, **not Markdown**. Separate paragraphs with `\n\n`.         |
| `author.name`   | yes      | Person or organisation. Shown on the card.                                                   |
| `author.handle` | no       | GitHub handle, no `@`. Links the author name when present.                                   |
| `repository`    | yes      | Public URL. Anyone must be able to read the source before installing.                        |
| `documentation` | no       | Adds a "Read the docs" button.                                                               |
| `install`       | no       | A single copyable command. Omit it when there is no one-liner.                               |
| `integrations`  | no       | Slugs from the set above.                                                                    |
| `published_at`  | no       | `YYYY-MM-DD`, the date you are adding it.                                                    |
| `stars`         | no       | See the note below. Defaults to `0`.                                                         |
| `installs`      | no       | See the note below. Defaults to `0`.                                                         |
| `official`      | no       | Reserved for Laravel-maintained agents. Leave it out.                                        |
| `featured`      | no       | Set by maintainers, not by contributors. Leave it out.                                       |

`stars` and `installs` are hand-entered snapshots that go stale the day after
they are written, and they drive the site's ordering. Leave them out of a new
entry and let a maintainer decide whether to populate them.

Write the `tagline` as the thing the agent does for someone, in words they would
use. "Plans three days in Lisbon around what is open and how far apart it is"
earns a click; "AI-powered travel optimisation solution" does not.

### 5. Validate

Install once, then run the suite:

```sh
composer install
composer test
```

It fails and names the agent on a duplicate slug, a malformed slug, a missing
or misspelled field, an unknown category or integration, an overlong tagline,
or Markdown in a description. Schema failures are reported as a JSON pointer:
`/agents/4` is the fifth entry in the array.

If the only complaint is formatting, `composer format` rewrites `agents.json`
in place and settles it.

Your editor also validates as you type: VS Code and PhpStorm both read the
`$schema` key at the top of `agents.json`. Fix anything they underline.

The same suite runs on your pull request, so a red run there is the same red
run you can reproduce locally. Both must be clean before step 6.

### 6. Open the pull request

One agent per pull request. Title it with the agent's name. In the body, say
what the agent does and link the repository.

## What gets merged

- **One job, described in a sentence someone can act on.** An agent that does
  six things well is six listings or none.
- **A repository anyone can read before they install it.** Public source is the
  bar. A landing page is not a repository.
- **An honest account of what it changes without asking.** If it opens pull
  requests, writes to a database, or spends money, the description says so.

A listing is a recommendation to run someone else's code against a reader's
application. Write it as though you will be asked to stand behind it.
