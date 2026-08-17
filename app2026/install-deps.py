#!/usr/bin/env python3
import subprocess
import sys
import os

os.chdir(os.path.dirname(os.path.abspath(__file__)))

try:
    print("Installing npm dependencies...")
    result = subprocess.run(['npm', 'install', 'xlsx'], capture_output=True, text=True)
    print(result.stdout)
    if result.stderr:
        print("Stderr:", result.stderr)
    print(f"Install completed with code: {result.returncode}")
except Exception as e:
    print(f"Error: {e}")
    sys.exit(1)
