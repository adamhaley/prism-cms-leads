# Agent instructions: prism-cms-leads

- **Keep consumer sites anonymous.** Never name the sites or clients that use this package in
  commit messages, PR titles or descriptions, release notes, code comments, the README or
  tests. Describe them generically: "an existing install", "a fresh install", "sites pinned to
  `^0.1`". The package must not know who its consumers are.
- **Commits:** Conventional Commit prefixes (`feat:`, `fix:`, `docs:`, `test:`, `chore:` …).
  semantic-release tags versions from them on push to `main`; don't add a `version` field to
  `composer.json` (Packagist reads the tags).
- **Branches:** work on `develop`; merge to `main` through a PR with a merge commit (no squash
  or rebase), then fast-forward `develop` to `main`.
- **Checks before pushing:** `composer test` and `composer format`.
