# MCP support

SJHWiki exposes a stateless Model Context Protocol (MCP) endpoint at `/mcp`
using Streamable HTTP and JSON-RPC 2.0. The endpoint supports protocol version
`2025-06-18`.

MCP requests use the same wiki permissions as the web application. Public
content is readable without authentication. Private content and mutation tools
require a user-linked bearer token or an authenticated web session.

## Enable and issue a token

Apply the database migration:

```sh
bin/cake migrations migrate
```

Issue a token for an active wiki account:

```sh
bin/cake mcp_token --user admin --name "Local development"
```

The complete token is printed once. Store it in the MCP client's secret or
credential manager, not in a repository. An optional expiry is accepted:

```sh
bin/cake mcp_token --user admin --name "Temporary" --expires "+7 days"
```

Tokens are stored only as SHA-256 hashes. Changing an account password or
email, or disabling it, revokes its MCP tokens.

## MCP client configuration

Configure an MCP client that supports remote Streamable HTTP with:

```json
{
  "mcpServers": {
    "sjhwiki": {
      "type": "http",
      "url": "http://wiki.example.test/mcp",
      "headers": {
        "Authorization": "Bearer TOKEN_FROM_MCP_TOKEN_COMMAND"
      }
    }
  }
}
```

Use HTTPS outside localhost. A browser-session MCP request must include the
application's normal CSRF protection; bearer-token clients are exempt from CSRF
because they do not use the browser cookie.

## Capabilities

The server provides readable wiki pages as MCP resources with URIs such as
`wiki://1/pages/2`.

Available read tools:

- `wiki_list`
- `wiki_search`
- `page_read`
- `media_list`
- `user_list` (administrator)
- `role_list`

Available mutation tools:

- `wiki_create` and `wiki_update`
- `page_create`, `page_update`, and `page_delete`
- `media_upload` and `media_delete`
- `user_create` and `user_update`
- `role_upsert` and `role_delete`

Call `tools/list` to retrieve current JSON input schemas. Page updates require
the current page `version` for optimistic concurrency. Image uploads accept
base64-encoded JPEG, PNG, GIF, or WebP data and use the same validation and
protected storage as browser uploads. Page revisions continue to use the normal
revision and Git queues.

Administrator tools require an application administrator. Other tools require
the corresponding wiki read, create, edit, delete, `manage_wiki`, or
`manage_roles` permission.

## Call an external MCP server

SJHWiki also includes a minimal outbound Streamable HTTP MCP client for testing
or automation:

```sh
bin/cake mcp_call \
  --url https://example.test/mcp \
  --method tools/list
```

Pass JSON method parameters with `--params`, and optionally a secret with
`--token`:

```sh
bin/cake mcp_call \
  --url http://127.0.0.1:8765/mcp \
  --method tools/call \
  --params '{"name":"wiki_list","arguments":{}}' \
  --token "$SJHWIKI_MCP_TOKEN"
```

Outbound requests reject HTTP failures and MCP JSON-RPC errors. Configure
network and proxy access separately for the deployment environment.
