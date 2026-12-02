"""
Bước 6: Đọc kết quả PHPUnit (JUnit XML) và điền vào file Excel test case.

Cách dùng (chạy ở thư mục gốc project, sau khi đã chạy `composer test`):
    python tests/tools/fill_excel_results.py

- Cột "Actual Result": test Pass -> "As expected: <Expected Result>"
                       test Fail -> thông báo lỗi PHPUnit
- Cột "Status": Pass / Fail / Not Run (không tìm thấy test trong lần chạy)
- Sheet Summary: điền "Run date" theo thời điểm chạy test
Yêu cầu: Python 3 + openpyxl (pip install openpyxl). Nhớ ĐÓNG file Excel trước khi chạy.
"""
import os
import sys
import xml.etree.ElementTree as ET
from datetime import datetime

from openpyxl import load_workbook

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
XML_PATH = os.path.join(ROOT, "tests", "results", "test-results.xml")
XLSX_PATH = os.path.join(ROOT, "tests", "ECar_MVP_Unit_Test_Cases.xlsx")


def read_results(path):
    """Trả về {"Class::method": ("Pass"|"Fail", message)}"""
    results = {}
    for case in ET.parse(path).getroot().iter("testcase"):
        key = f'{case.get("class") or case.get("classname")}::{case.get("name")}'
        problem = case.find("failure")
        if problem is None:
            problem = case.find("error")
        if problem is not None:
            text = problem.get("message") or problem.text or "Failed"
            # Dòng đầu thường là tên test -> bỏ đi, lấy câu báo lỗi thật
            lines = [ln.strip() for ln in text.splitlines() if ln.strip() and ln.strip() != key]
            results[key] = ("Fail", "FAILED: " + (lines[0] if lines else "Failed")[:300])
        elif case.find("skipped") is not None:
            results[key] = ("Not Run", "Skipped")
        else:
            results[key] = ("Pass", None)
    return results


def find_columns(ws, header_row=4):
    cols = {}
    for cell in ws[header_row]:
        if cell.value:
            cols[str(cell.value).strip()] = cell.column
    for name in ("Test ID", "Expected Result", "PHPUnit Test", "Actual Result", "Status"):
        if name not in cols:
            sys.exit(f'Column "{name}" not found in row {header_row} of the Test Cases sheet.')
    return cols


def main():
    if not os.path.exists(XML_PATH):
        sys.exit("tests/results/test-results.xml not found - run `composer test` first.")

    results = read_results(XML_PATH)
    run_time = datetime.fromtimestamp(os.path.getmtime(XML_PATH))

    try:
        wb = load_workbook(XLSX_PATH)
    except PermissionError:
        sys.exit("The Excel file is open - close Excel and run again.")

    ws = wb["Test Cases"]
    cols = find_columns(ws)
    counts = {"Pass": 0, "Fail": 0, "Not Run": 0}

    for row in range(5, ws.max_row + 1):
        if not ws.cell(row, cols["Test ID"]).value:
            continue
        test_name = str(ws.cell(row, cols["PHPUnit Test"]).value or "").strip()
        status, message = results.get(test_name, ("Not Run", "Test not found in the PHPUnit run"))
        if status == "Pass":
            message = "As expected: " + str(ws.cell(row, cols["Expected Result"]).value or "")
        ws.cell(row, cols["Actual Result"]).value = message
        ws.cell(row, cols["Status"]).value = status
        counts[status] += 1

    # Điền ngày chạy vào sheet Summary
    if "Summary" in wb.sheetnames:
        s = wb["Summary"]
        for row in range(1, 10):
            if str(s.cell(row, 1).value or "").strip().lower() == "run date":
                s.cell(row, 2).value = run_time.strftime("%d/%m/%Y %H:%M")

    wb.calculation.fullCalcOnLoad = True  # Excel tự tính lại bảng Summary khi mở
    try:
        wb.save(XLSX_PATH)
    except PermissionError:
        sys.exit("The Excel file is open - close Excel and run again.")

    print(f"Updated {XLSX_PATH}")
    print(f"Run date: {run_time:%d/%m/%Y %H:%M}  |  Pass: {counts['Pass']}  Fail: {counts['Fail']}  Not Run: {counts['Not Run']}")


if __name__ == "__main__":
    main()
