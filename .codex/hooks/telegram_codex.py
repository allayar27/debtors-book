#!/usr/bin/env python3
"""Compatibility entrypoint for a Codex session with a cached hook command."""
import os

os.execvp("php", ["php", "/Users/rtx/projects/debtors-book/.codex/hooks/telegram_codex.php"])
