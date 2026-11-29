import type { Request, Response } from 'express';
import { db, GenderTheme, ThemeConfig } from '../db/store.js';

export function isHttpsRequest(req: Request): boolean {
  const proto = String(req.get('x-forwarded-proto') || '').split(',')[0].trim().toLowerCase();
  return Boolean(req.secure || proto === 'https');
}

export function setThemeCookie(req: Request, res: Response, theme: GenderTheme): void {
  const isHttps = isHttpsRequest(req);
  res.cookie('selected_theme', theme, {
    maxAge: 86400 * 30 * 1000,
    path: '/',
    httpOnly: false,
    sameSite: isHttps ? 'none' : 'lax',
    secure: isHttps,
  });
}

export interface ThemeHighlights {
  tagline: string;
  service_icons: { icon: string; title: string; desc: string }[];
  gallery_labels: string[];
  staff_label: string;
  promotions: { title: string; desc: string; price: string; badge: string }[];
}

export interface GalleryFilter {
  filter: string;
  icon: string;
  label: string;
}

export function getThemeDetails(selectedTheme: GenderTheme): ThemeConfig {
  const found = db.themes.find((t) => t.gender_category === selectedTheme);
  if (found) return found;
  return db.themes[1];
}

export function getBrandName(selectedTheme: GenderTheme): string {
  return selectedTheme === 'male' ? 'Elegance Barber' : 'Elegance Salon';
}

export function getThemeHighlights(selectedTheme: GenderTheme): ThemeHighlights {
  if (selectedTheme === 'male') {
    return {
      tagline: 'Precision Grooming & Styling',
      service_icons: [
        { icon: 'bi-scissors', title: "Men's Haircuts", desc: 'Classic & modern cuts' },
        { icon: 'bi-gender-male', title: 'Beard Styling', desc: 'Shape & define your beard' },
        { icon: 'bi-droplet', title: 'Shaving', desc: 'Hot towel & razor shave' },
        { icon: 'bi-palette', title: 'Hair Coloring', desc: 'Bold color transformations' },
        { icon: 'bi-stars', title: 'Facial', desc: 'Deep cleansing treatment' },
      ],
      gallery_labels: ["Men's Haircuts", 'Beard Styling', 'Hair Coloring'],
      staff_label: 'Our Barbers',
      promotions: [
        { title: 'Grooming Combo', desc: 'Haircut + Beard Trim', price: 'Rs. 750', badge: 'Popular' },
        { title: 'Weekend Special', desc: '20% off all facials', price: 'Limited', badge: 'Offer' },
      ],
    };
  }
  return {
    tagline: 'Where Beauty Meets Elegance',
    service_icons: [
      { icon: 'bi-scissors', title: 'Hair Styling', desc: 'Trendy cuts & styling' },
      { icon: 'bi-brush', title: 'Makeup', desc: 'Party & bridal looks' },
      { icon: 'bi-hand-index-thumb', title: 'Nail Art', desc: 'Creative nail designs' },
      { icon: 'bi-gem', title: 'Bridal Services', desc: 'Complete bridal packages' },
      { icon: 'bi-droplet-half', title: 'Hair Spa', desc: 'Restorative treatments' },
    ],
    gallery_labels: ['Makeup', 'Hairstyles', 'Nail Art', 'Hair Coloring'],
    staff_label: 'Our Beauticians',
    promotions: [
      { title: 'Bridal Package', desc: 'Makeup + Hair + Trial', price: 'Rs. 35,000', badge: 'Premium' },
      { title: 'Spa Day', desc: 'Hair Spa + Manicure combo', price: 'Rs. 4,000', badge: 'Save 15%' },
    ],
  };
}

export function getGalleryFilters(selectedTheme: GenderTheme): GalleryFilter[] {
  if (selectedTheme === 'male') {
    return [
      { filter: 'all', icon: 'bi-grid', label: 'All' },
      { filter: "Men's Haircuts", icon: 'bi-scissors', label: "Men's Haircuts" },
      { filter: 'Beard Styling', icon: 'bi-gender-male', label: 'Beard Styles' },
      { filter: 'Hair Coloring', icon: 'bi-palette', label: 'Hair Transformations' },
    ];
  }
  return [
    { filter: 'all', icon: 'bi-grid', label: 'All' },
    { filter: 'Makeup', icon: 'bi-brush', label: 'Bridal Makeup' },
    { filter: 'Hairstyles', icon: 'bi-scissors', label: 'Hairstyles' },
    { filter: 'Manicure & Pedicure', icon: 'bi-hand-index-thumb', label: 'Nail Art' },
    { filter: 'Hair Coloring', icon: 'bi-palette', label: 'Hair Coloring' },
  ];
}

export function getThemeCssVars(selectedTheme: GenderTheme, themeDetails: ThemeConfig) {
  const primary = themeDetails.primary_color;
  const secondary = themeDetails.secondary_color;

  if (selectedTheme === 'male') {
    return {
      primary,
      secondary,
      bg: '#111112',
      body_bg: '#151518',
      card_bg: '#1c1c20',
      section_bg: '#111114',
      text: '#ffffff',
      text_muted: '#aaaaaa',
      border: '#2a2a30',
      card_border: '1px solid #2a2a30',
      navbar_bg: 'rgba(17, 17, 20, 0.97)',
      hero_bg: 'linear-gradient(135deg, #0d0d0f 0%, #1c1c22 50%, #252530 100%)',
      footer_bg: '#0a0a0c',
      accent: '#f5c76a',
      accent_secondary: '#d4a843',
      btn_text: '#111111',
      font_heading: "'Montserrat', sans-serif",
      auth_bg: 'linear-gradient(135deg, #0d0d0f 0%, #1c1c22 100%)',
      auth_card_bg: 'rgba(28, 28, 32, 0.95)',
    };
  }
  return {
    primary,
    secondary,
    bg: '#ffffff',
    body_bg: '#fdf6f8',
    card_bg: '#ffffff',
    section_bg: '#fff5f7',
    text: '#333333',
    text_muted: '#6c757d',
    border: '#f0d4dc',
    card_border: '1px solid #f5e0e6',
    navbar_bg: 'rgba(255, 255, 255, 0.97)',
    hero_bg: 'linear-gradient(135deg, #ff9a9e 0%, #c471ed 50%, #fecfef 100%)',
    footer_bg: '#2d1b3d',
    accent: '#ff6b8b',
    accent_secondary: '#b76e79',
    btn_text: '#ffffff',
    font_heading: "'Cormorant Garamond', serif",
    auth_bg: 'linear-gradient(135deg, #ff9a9e 0%, #c471ed 100%)',
    auth_card_bg: 'rgba(255, 255, 255, 0.95)',
  };
}
