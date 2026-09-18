#!/usr/bin/env python3
"""
옥성공업(https://www.oksung.co) 가방 부자재 14개 카테고리 (396종) 스크레이퍼
- curl_cffi 기반 Cloudflare 우회 및 polite crawling (캐싱 지원)
- 스펙(재질, 크기, 색상) 및 이미지 다운로드
- data/parts.json 및 data/parts.csv 생성
"""

import os
import re
import sys
import time
import json
import csv
import xml.etree.ElementTree as ET
from pathlib import Path
from concurrent.futures import ThreadPoolExecutor
from curl_cffi import requests

BASE_DIR = Path(__file__).resolve().parent.parent
DATA_DIR = BASE_DIR / "data"
CACHE_DIR = DATA_DIR / "cache"
IMAGES_DIR = DATA_DIR / "images"

CATEGORY_MAP = {
    "zp": {"name": "지퍼 풀", "parent": "사출 부자재"},
    "others-1": {"name": "기타 가방 부속", "parent": "사출 부자재"},
    "buckle-1": {"name": "버클", "parent": "사출 부자재"},
    "ring-1": {"name": "링", "parent": "사출 부자재"},
    "wh-1": {"name": "웨빙 핸들", "parent": "사출 부자재"},
    "key-hook-1": {"name": "키 훅", "parent": "사출 부자재"},
    "dog-hook-rdh-1": {"name": "독 훅 (개고리)", "parent": "사출 부자재"},
    "cord-lock-1": {"name": "코드 락", "parent": "사출 부자재"},
    "coner-cover-1": {"name": "코너 커버", "parent": "사출 부자재"},
    "zipper-clip-1": {"name": "지퍼 클립", "parent": "사출 부자재"},
    "shoulder-pad-1": {"name": "숄더 패드", "parent": "사출 부자재"},
    "frame-sheet-1": {"name": "프레임 시트", "parent": "내부 구조재"},
    "honey-comb-1": {"name": "허니컴", "parent": "내부 구조재"},
    "tray-1": {"name": "바닥 트레이", "parent": "내부 구조재"},
}

PLACEHOLDER_SUBSTRINGS = [
    "Image-place-holder",
    "a724c0_caea8365f1b0436eac07a18b5549e1ba", # placeholder png
]


def make_safe_slug(s: str) -> str:
    s = s.strip().lower()
    s = s.replace("'", "").replace('"', "").replace("(", "").replace(")", "")
    s = re.sub(r"[^a-z0-9\-_]+", "-", s)
    s = re.sub(r"-+", "-", s).strip("-")
    return s


def get_sitemap_urls(session):
    sitemap_url = "https://www.oksung.co/sitemap.xml"
    print(f"Fetching root sitemap: {sitemap_url}")
    resp = session.get(sitemap_url)
    if resp.status_code != 200:
        raise RuntimeError(f"Failed to fetch sitemap: {resp.status_code}")

    root = ET.fromstring(resp.content)
    ns = {"s": "http://www.sitemaps.org/schemas/sitemap/0.9"}

    items_by_cat = {}
    for sm in root.findall("s:sitemap", ns):
        loc = sm.find("s:loc", ns).text
        for cat_slug in CATEGORY_MAP:
            if f"dynamic-{cat_slug}_p_" in loc:
                print(f"Fetching sub-sitemap for {cat_slug}...")
                s_resp = session.get(loc)
                s_root = ET.fromstring(s_resp.content)
                urls = [u.find("s:loc", ns).text for u in s_root.findall("s:url", ns)]
                items_by_cat[cat_slug] = urls
                print(f"  -> {cat_slug}: {len(urls)} items")

    total = sum(len(u) for u in items_by_cat.values())
    print(f"Total bag parts URLs collected: {total}")
    return items_by_cat


def fetch_html_cached(session, url: str, cat_slug: str) -> str:
    slug_part = url.rstrip("/").split("/")[-1]
    safe_name = make_safe_slug(slug_part)
    cat_cache_dir = CACHE_DIR / cat_slug
    cat_cache_dir.mkdir(parents=True, exist_ok=True)
    cache_file = cat_cache_dir / f"{safe_name}.html"

    if cache_file.exists() and cache_file.stat().st_size > 2000:
        return cache_file.read_text(encoding="utf-8")

    # Fetch with retries
    retries = 3
    for attempt in range(retries):
        try:
            resp = session.get(url, timeout=30)
            if resp.status_code == 200 and len(resp.text) > 2000:
                cache_file.write_text(resp.text, encoding="utf-8")
                time.sleep(0.3)
                return resp.text
            elif resp.status_code == 429:
                wait_t = 3 * (attempt + 1)
                print(f"  [429 Rate limited] Backing off {wait_t}s...")
                time.sleep(wait_t)
            else:
                print(f"  [HTTP {resp.status_code}] for {url}")
                time.sleep(1)
        except Exception as e:
            print(f"  [Error {e}] on attempt {attempt+1} for {url}")
            time.sleep(2)

    raise RuntimeError(f"Failed to fetch {url} after {retries} attempts")


def extract_data_from_html(html: str, url: str, cat_slug: str):
    raw_slug = url.rstrip("/").split("/")[-1]
    slug = make_safe_slug(raw_slug)

    scripts = re.findall(r"<script[^>]*>(.*?)</script>", html, re.DOTALL)
    row = None
    for s in scripts:
        if '"rows":[' in s:
            try:
                data = json.loads(s)
                def get_rows(obj):
                    if isinstance(obj, dict):
                        if "rows" in obj and isinstance(obj["rows"], list) and len(obj["rows"]) > 0:
                            return obj["rows"]
                        for v in obj.values():
                            res = get_rows(v)
                            if res: return res
                    elif isinstance(obj, list):
                        for v in obj:
                            res = get_rows(v)
                            if res: return res
                    return None
                r = get_rows(data)
                if r:
                    row = r[0]
                    break
            except Exception:
                pass

    name = ""
    specs = []
    image_slugs = []

    if row:
        # Title extraction
        name = row.get("itemNameTitle")
        if not name or name.strip() == "":
            item2 = row.get("itemName2") or row.get("tegseuteu3") or ""
            if "Item #" in item2:
                name = item2.split("Item #")[-1].strip()
            elif row.get("title") and row.get("title").strip().upper() not in [
                "ZIPPER PULL", "BUCKLE", "RING", "WEBBING HANDLE", "KEY HOOK",
                "DOG HOOK (RDH)", "CORD LOCK", "CORNER COVER", "ZIPPER CLIP",
                "SHOULDER PAD", "FRAME SHEET", "HONEY COMB", "TRAY", "OTHERS"
            ]:
                name = row.get("title").strip()
            else:
                name = slug.replace("-", " ").upper()
        else:
            name = name.strip()

        # Specs extraction & normalization
        mat = row.get("material") or row.get("materail")
        size = row.get("size")
        col = row.get("color")

        # Check clean values
        def clean_val(v):
            if v is None: return ""
            v = str(v).strip()
            if v in [".", "-", ""]: return ""
            return v

        clean_mat = clean_val(mat)
        clean_size = clean_val(size)
        clean_col = clean_val(col)

        if clean_mat:
            specs.append({"key": "재질", "value": clean_mat})
        if clean_size:
            specs.append({"key": "크기", "value": clean_size})
        if clean_col:
            specs.append({"key": "색상", "value": clean_col})

        # Images extraction from row
        def find_media_ids(obj):
            m_ids = []
            if isinstance(obj, str):
                for pat in [r'wix:image://v1/([^/#?]+~mv2\.[a-zA-Z0-9]+)', r'static\.wixstatic\.com/media/([^/#?]+~mv2\.[a-zA-Z0-9]+)']:
                    for match in re.findall(pat, obj):
                        if not any(ph in match for ph in PLACEHOLDER_SUBSTRINGS):
                            m_ids.append(match)
            elif isinstance(obj, dict):
                for v in obj.values():
                    m_ids.extend(find_media_ids(v))
            elif isinstance(obj, list):
                for item in obj:
                    m_ids.extend(find_media_ids(item))
            return m_ids

        image_slugs = find_media_ids(row)


    if not name:
        name = slug.replace("-", " ").upper()

    # Deduplicate images while preserving order
    image_slugs = list(dict.fromkeys(image_slugs))

    # Determine status
    status = "publish" if len(image_slugs) > 0 else "draft"

    # Image URLs: Wix raw media URL is https://static.wixstatic.com/media/{mediaId}~mv2.{ext}
    image_urls = [f"https://static.wixstatic.com/media/{s}" for s in image_slugs]

    image_files = []
    for idx, s in enumerate(image_slugs):
        ext = s.split(".")[-1].lower() if "." in s else "jpg"
        if idx == 0:
            fn = f"{slug}.{ext}"
        else:
            fn = f"{slug}-{idx+1}.{ext}"
        image_files.append({"filename": fn, "url": f"https://static.wixstatic.com/media/{s}"})

    # If specs empty, add at least a default specs entry if none exists
    if not specs:
        # Fallback inspection of HTML table
        table_m = re.search(r"<table[^>]*>(.*?)</table>", html, re.DOTALL)
        if table_m:
            th_list = re.findall(r"<th[^>]*>(?:<div[^>]*>)*([^<]+)", table_m.group(1))
            td_list = re.findall(r"<td[^>]*>(?:<div[^>]*>)*([^<]+)", table_m.group(1))
            for k, v in zip(th_list, td_list):
                k = k.strip()
                v = v.strip()
                if v and v not in [".", "-"]:
                    kn = "재질" if k.lower() in ["material", "materail"] else ("크기" if k.lower() == "size" else ("색상" if k.lower() == "color" else k))
                    specs.append({"key": kn, "value": v})

    # If no specs found, leave specs empty
    return {
        "sku": slug,
        "name": name,
        "slug": slug,
        "category_slug": cat_slug,
        "category_name": CATEGORY_MAP[cat_slug]["name"],
        "parent_category": CATEGORY_MAP[cat_slug]["parent"],
        "specs": specs,
        "status": status,
        "images": image_files,
        "featured_image": image_files[0]["filename"] if image_files else None,
        "gallery_images": [img["filename"] for img in image_files[1:]] if len(image_files) > 1 else [],
        "source_url": url,
    }


def download_single_image(session, img_info):
    fn = img_info["filename"]
    url = img_info["url"]
    dest = IMAGES_DIR / fn
    if dest.exists() and dest.stat().st_size > 1000:
        return True

    for attempt in range(3):
        try:
            resp = session.get(url, timeout=30)
            if resp.status_code == 200 and len(resp.content) > 500:
                dest.write_bytes(resp.content)
                return True
            time.sleep(0.5)
        except Exception as e:
            time.sleep(1)
    return False


def main():
    CACHE_DIR.mkdir(parents=True, exist_ok=True)
    IMAGES_DIR.mkdir(parents=True, exist_ok=True)

    session = requests.Session(impersonate="chrome120")

    # 1. Sitemap collection
    items_by_cat = get_sitemap_urls(session)

    all_parts = []
    all_images = []

    print("\n--- Scraping product pages ---")
    count = 0
    total = sum(len(urls) for urls in items_by_cat.values())

    for cat_slug, urls in items_by_cat.items():
        print(f"\nProcessing category {cat_slug} ({len(urls)} items)...")
        for url in urls:
            count += 1
            html = fetch_html_cached(session, url, cat_slug)
            part_data = extract_data_from_html(html, url, cat_slug)
            all_parts.append(part_data)
            all_images.extend(part_data["images"])
            if count % 20 == 0 or count == total:
                print(f"  Progress: {count}/{total} ({part_data['slug']} -> {part_data['name']})")

    # Save data/parts.json
    parts_json_file = DATA_DIR / "parts.json"
    parts_json_file.write_text(json.dumps(all_parts, indent=2, ensure_ascii=False), encoding="utf-8")
    print(f"\nSaved {len(all_parts)} parts to {parts_json_file}")

    # Save data/parts.csv
    parts_csv_file = DATA_DIR / "parts.csv"
    with open(parts_csv_file, "w", newline="", encoding="utf-8") as f:
        writer = csv.writer(f)
        writer.writerow(["sku", "type", "name", "slug", "spec_material", "spec_size", "spec_color", "image_filename", "status"])
        for p in all_parts:
            spec_mat = next((s["value"] for s in p["specs"] if s["key"] == "재질"), "")
            spec_size = next((s["value"] for s in p["specs"] if s["key"] == "크기"), "")
            spec_col = next((s["value"] for s in p["specs"] if s["key"] == "색상"), "")
            writer.writerow([
                p["sku"],
                p["category_slug"],
                p["name"],
                p["slug"],
                spec_mat,
                spec_size,
                spec_col,
                p["featured_image"] or "",
                p["status"]
            ])
    print(f"Saved CSV to {parts_csv_file}")

    # 2. Download images concurrently
    print(f"\n--- Downloading images ({len(all_images)} total) ---")
    img_session = requests.Session(impersonate="chrome120")
    # Dedup images by filename
    unique_imgs = {img["filename"]: img for img in all_images}.values()
    print(f"Unique images to download: {len(unique_imgs)}")

    with ThreadPoolExecutor(max_workers=8) as executor:
        futures = [executor.submit(download_single_image, img_session, img) for img in unique_imgs]
        done_cnt = 0
        for f in futures:
            if f.result():
                done_cnt += 1
            if done_cnt % 50 == 0 or done_cnt == len(unique_imgs):
                print(f"  Downloaded: {done_cnt}/{len(unique_imgs)} images")

    print("\nScraping and image download complete!")


if __name__ == "__main__":
    main()
