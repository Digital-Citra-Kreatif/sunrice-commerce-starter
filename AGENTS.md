# Working on storefront starters

Read the [storefront architecture and starter author guide](docs/storefront-architecture.md) before changing a theme or importer.

- Keep each starter’s layout, assets, sample content and importer scoped to its slug.
- Compose Commerce’s native shopping features and Account’s native identity, session and portal behavior through their supported extension points. Use CMS entries for editable editorial content.
- Route reusable shopping behavior to Commerce and identity or portal policy changes to Sunrice Account. Keep theme-specific presentation in the starter.
