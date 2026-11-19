# FILE MAP — where this file lives and which classes it connects to
# Location : hardware/ai_parking/download_plate_model.py
# Type: test, probe, or helper script. This is not the always-running service.
# Live AI service: hardware/ai_parking/ai_parking_service.py
# Local Python modules used by this file:
#   hardware/ai_parking/load_env.py
#   hardware/ai_parking/plate_models.py
# Mentioned by:
#   scripts/setup-plate-model.ps1
#   scripts/start-ai-parking.ps1
"""Download pretrained license-plate YOLO weights into hardware/ai_parking/models/plate.pt."""

from __future__ import annotations

import argparse

from load_env import load_project_env
from plate_models import ensure_plate_model, list_variants, resolve_variant

load_project_env()


# main — Starts the program. Follow the lines below from top to bottom.

def main() -> None:
    parser = argparse.ArgumentParser(
        description="Download pretrained YOLO license-plate detector (saved as models/plate.pt)."
    )
    parser.add_argument(
        "--variant",
        "-v",
        default=None,
        help="Model variant: v1n (fast), v1s (default), v1m (accurate)",
    )
    parser.add_argument("--force", action="store_true", help="Re-download even if plate.pt exists.")
    parser.add_argument("--list", action="store_true", help="List supported plate models and exit.")
    args = parser.parse_args()

    if args.list:
        print(list_variants())
        return

    variant = args.variant or resolve_variant()
    path = ensure_plate_model(variant=variant, force=args.force)
    print(f"Ready: {path} ({path.stat().st_size // (1024 * 1024)} MB)")


if __name__ == "__main__":
    main()
