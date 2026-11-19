# FILE MAP — where this file lives and which classes it connects to
# Location : hardware/ai_parking/test_monitor_scan.py
# Classes in this file: MonitorScanTest
# Type: test, probe, or helper script. This is not the always-running service.
# Live AI service: hardware/ai_parking/ai_parking_service.py
# Local Python modules used by this file:
#   hardware/ai_parking/monitor_scan.py
"""Unit tests for monitor_scan view mapping. Run: python test_monitor_scan.py"""

from __future__ import annotations

import unittest

from monitor_scan import boxes_intersect, clamp01, view_to_xyxy


# Class MonitorScanTest in test_monitor_scan.py.
# The methods indented under this class belong to it.

class MonitorScanTest(unittest.TestCase):
    # Class: MonitorScanTest.
    # test_clamp01 — Test clamp01.

    def test_clamp01(self):
        self.assertEqual(clamp01(-1), 0.0)
        self.assertEqual(clamp01(2), 1.0)
        self.assertEqual(clamp01(0.25), 0.25)

    # Class: MonitorScanTest.
    # test_full_view_covers_frame — Test full view covers frame.

    def test_full_view_covers_frame(self):
        x1, y1, x2, y2 = view_to_xyxy((720, 1280, 3), {"x": 0, "y": 0, "w": 1, "h": 1}, pad=0)
        self.assertEqual((x1, y1, x2, y2), (0, 0, 1280, 720))

    # Class: MonitorScanTest.
    # test_zoomed_center_maps_to_middle — Test zoomed center maps to middle.

    def test_zoomed_center_maps_to_middle(self):
        x1, y1, x2, y2 = view_to_xyxy(
            (1000, 1000, 3),
            {"x": 0.4, "y": 0.4, "w": 0.2, "h": 0.2},
            pad=0,
        )
        self.assertEqual((x1, y1, x2, y2), (400, 400, 600, 600))

    # Class: MonitorScanTest.
    # test_boxes_intersect — Test boxes intersect.

    def test_boxes_intersect(self):
        self.assertTrue(boxes_intersect((0, 0, 50, 50), (40, 40, 80, 80)))
        self.assertFalse(boxes_intersect((0, 0, 10, 10), (20, 20, 30, 30)))


if __name__ == "__main__":
    unittest.main()
