# Contributing

Max Store is a lab project. It is here for people who want a real, unfinished
WooCommerce extension to read, repair and extend, and it is a fair place for a first
pull request. You do not need permission to start: fork it, pick something, and try.

## Where to start

1. Read the [README](README.md) for what the plugin does and how its files fit together.
2. Run it. [tests/README.md](tests/README.md) shows how to start a throwaway WordPress
   with WooCommerce and the plugin in it, with one command.
3. Pick an entry from [docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md). Each one says where
   the code is, what happens, and whether it was seen by running the plugin or only by
   reading it. The ones marked **first issue** are small and self-contained.
4. Look at how the three holes closed in 2.1.1 were handled: a test that fails first, a
   small change, the test passing. That is the pattern to follow.

## What a good pull request looks like

- **One problem.** A small pull request that closes one entry is better than a large
  one that touches five.
- **Show it.** Say how you reproduced the problem and how you checked the fix. If the
  change is about who may do what, add a case to `tests/run.sh`.
- **If an entry is marked "by reading",** confirming it by running the plugin (or
  showing that it is wrong) is a useful contribution on its own. Say what you ran.
- **Follow the WordPress coding standards.** Escape everything that is printed, clean
  everything that is saved, and check a nonce and a capability before any change.
- **Keep the list true.** When you close an entry, move it to the "Closed" part of
  `docs/KNOWN-ISSUES.md` with the version, and add a line to the README's change list.
- **Before a large change** (the payout work, the order storage, the store model), open
  an issue first so the approach can be agreed.

## Sign off every commit

This project uses the Developer Certificate of Origin, not a contributor licence
agreement. By signing off you certify that you wrote the change or have the right to
submit it under the project's licence (<https://developercertificate.org/>):

```bash
git commit -s -m "fix: describe the change"
```

A check on every pull request enforces it.

## Security

The known security problems are public, in `docs/KNOWN-ISSUES.md`, and fixing one is an
ordinary pull request. For a new one, see [SECURITY.md](SECURITY.md).

## Conduct

Be kind. The MaxsysLab projects follow the Contributor Covenant; the full text is in
the [Herald repository](https://github.com/MaxsysLab/herald/blob/main/CODE_OF_CONDUCT.md).
