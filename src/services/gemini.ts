import fs from 'node:fs/promises';
import path from 'node:path';
import { GoogleGenAI, GenerateContentResponse } from '@google/genai';
import { db } from '../db/store.js';

const ALLOWED_IMAGE_MODELS = new Set([
  'gemini-3.1-flash-lite-image',
  'gemini-nano-banana-2.1',
  'gemini-3-pro-image',
]);

const ALLOWED_CHAT_MODELS = new Set([
  'gemini-4-hydrogen',
  'gemini-3.1-flash-lite',
  'gemini-4-neon',
]);

function getClient(): GoogleGenAI {
  const apiKey = (process.env.GEMINI_API_KEY || '').trim();
  if (!apiKey) {
    throw new Error('Gemini API key is not configured. Please select an API key in Settings > Secrets.');
  }
  return new GoogleGenAI({
    apiKey,
    httpOptions: {
      headers: {
        'User-Agent': 'aistudio-build',
      },
    },
  });
}

function formatGeminiError(err: unknown): Error {
  const raw = err instanceof Error ? err.message : String(err || 'Gemini API request failed');
  const upper = raw.toUpperCase();
  if (upper.includes('PERMISSION_DENIED') || upper.includes('API_KEY_INVALID') || upper.includes('403') || upper.includes('400')) {
    return new Error('Gemini API key error. Please check or select a valid API key in the Settings > Secrets panel.');
  }
  if (upper.includes('RESOURCE_EXHAUSTED') || upper.includes('429')) {
    return new Error('Gemini API quota exhausted. Please check your billing-enabled API key in Settings > Secrets.');
  }
  if (upper.includes('NOT_FOUND') || upper.includes('404')) {
    return new Error('Requested Gemini model was not found. Using active Gemini models.');
  }
  return new Error(`Gemini AI error: ${raw}`);
}

async function withRetry<T>(fn: () => Promise<T>, maxRetries = 2): Promise<T> {
  let lastErr: unknown;
  for (let attempt = 0; attempt <= maxRetries; attempt++) {
    try {
      return await fn();
    } catch (err: unknown) {
      lastErr = err;
      const msg = err instanceof Error ? err.message.toUpperCase() : '';
      const isTransient = msg.includes('503') || msg.includes('UNAVAILABLE') || msg.includes('FETCH') || msg.includes('TIMEOUT');
      if (!isTransient || attempt === maxRetries) {
        throw formatGeminiError(err);
      }
      await new Promise((r) => setTimeout(r, 600 * Math.pow(2, attempt)));
    }
  }
  throw formatGeminiError(lastErr);
}

export class GeminiSalonService {
  private chatModel: string;
  private imageModel: string;

  constructor() {
    const savedChat = (db.site_settings.get('gemini_chat_model') || process.env.GEMINI_CHAT_MODEL || 'gemini-4-hydrogen').trim();
    const savedImage = (db.site_settings.get('gemini_image_model') || process.env.GEMINI_IMAGE_MODEL || 'gemini-3.1-flash-lite-image').trim();
    this.chatModel = ALLOWED_CHAT_MODELS.has(savedChat) ? savedChat : 'gemini-4-hydrogen';
    this.imageModel = ALLOWED_IMAGE_MODELS.has(savedImage) ? savedImage : 'gemini-3.1-flash-lite-image';
  }

  isConfigured(): boolean {
    return Boolean((process.env.GEMINI_API_KEY || '').trim());
  }

  async generateChatReply(message: string, theme = 'female'): Promise<string> {
    const ai = getClient();
    const isMale = theme === 'male';
    const salonName = isMale ? 'Elegance Barber' : 'Elegance Salon';
    const weekdayHours = db.site_settings.get('weekday_hours') || 'Monday - Saturday: 10:00 AM - 10:00 PM';
    const sundayHours = db.site_settings.get('sunday_hours') || 'Sunday: 12:00 PM - 8:00 PM';
    const address = db.site_settings.get('address') || 'ABC Salon, Gulshan-e-Iqbal, Karachi';
    const phone = db.site_settings.get('phone') || '+92 300 1234567';
    const serviceContext = isMale
      ? `Men services: Hair Cut Rs. 500, Beard Trim Rs. 300, Hot Towel Shave Rs. 700, Facial Rs. 1500, Hair Color Rs. 2500. Hours: ${weekdayHours}; ${sundayHours}. Address: ${address}. Phone: ${phone}.`
      : `Women services: Hair Cut Rs. 1000, Hair Spa Rs. 2500, Party Makeup Rs. 5000, Bridal Makeup Rs. 25000, Manicure Rs. 2000, Pedicure Rs. 2500. Hours: ${weekdayHours}; ${sundayHours}. Address: ${address}. Phone: ${phone}.`;

    const response: GenerateContentResponse = await withRetry(() =>
      ai.models.generateContent({
        model: this.chatModel,
        contents: message,
        config: {
          systemInstruction: `You are ${salonName}'s helpful website assistant. Answer briefly (2-4 sentences), warmly, and only about salon services, pricing, bookings, memberships, timings, address, gallery, and AI Try-On. If asked to book, guide the user to the Book page. ${serviceContext}`,
        },
      })
    );

    const reply = (response.text ?? '').trim();
    if (!reply) {
      throw new Error('Gemini assistant returned an empty response.');
    }
    return reply;
  }

  async generateHairstylePreview(params: {
    userImagePath: string;
    styleImageUrl: string;
    prompt: string;
    gender: string;
    faceShape: string;
    hairLength: string;
    styleName: string;
  }): Promise<Buffer> {
    const ai = getClient();

    const userBuf = await fs.readFile(params.userImagePath);
    const ext = path.extname(params.userImagePath).toLowerCase().replace('.', '') || 'jpeg';
    const userMime = ext === 'png' ? 'image/png' : ext === 'webp' ? 'image/webp' : 'image/jpeg';

    const parts: Array<{ text: string } | { inlineData: { data: string; mimeType: string } }> = [
      {
        inlineData: {
          data: userBuf.toString('base64'),
          mimeType: userMime,
        },
      },
      {
        text: `Photorealistic salon makeover preview. Keep the person's exact face identity, skin tone, and facial features recognizable while applying this style.\nStyle: ${params.styleName}\nClient gender: ${params.gender}\nFace shape: ${params.faceShape}\nHair length: ${params.hairLength}\nInstructions: ${params.prompt}`,
      },
    ];

    if (params.styleImageUrl) {
      try {
        let styleBuf: Buffer | null = null;
        let styleMime = 'image/jpeg';
        if (params.styleImageUrl.startsWith('/uploads/') || params.styleImageUrl.startsWith('/assets/images/')) {
          const localPath = params.styleImageUrl.startsWith('/assets/images/')
            ? path.resolve(process.cwd(), 'src', params.styleImageUrl.replace(/^\/+/, ''))
            : path.resolve(process.cwd(), params.styleImageUrl.replace(/^\/+/, ''));
          styleBuf = await fs.readFile(localPath);
          const sExt = path.extname(localPath).toLowerCase().replace('.', '');
          styleMime = sExt === 'png' ? 'image/png' : sExt === 'webp' ? 'image/webp' : 'image/jpeg';
        } else if (params.styleImageUrl.startsWith('http://') || params.styleImageUrl.startsWith('https://')) {
          const imgRes = await fetch(params.styleImageUrl, { signal: AbortSignal.timeout(5000) });
          if (imgRes.ok) {
            const arr = await imgRes.arrayBuffer();
            styleBuf = Buffer.from(arr);
            styleMime = imgRes.headers.get('content-type')?.split(';')[0] || 'image/jpeg';
          }
        }
        if (styleBuf) {
          parts.push({
            inlineData: {
              data: styleBuf.toString('base64'),
              mimeType: styleMime,
            },
          });
          parts.push({ text: 'Use the second image only as hairstyle/beauty reference and apply it onto the person in the first image.' });
        }
      } catch {
        // Optional style reference image could not be fetched; text prompt remains intact.
      }
    }

    const response: GenerateContentResponse = await withRetry(() =>
      ai.models.generateContent({
        model: this.imageModel,
        contents: { parts },
        config: {
          imageConfig: {
            aspectRatio: '3:4',
          },
        },
      })
    );

    const responseParts = response.candidates?.[0]?.content?.parts ?? [];
    for (const part of responseParts) {
      if (part.inlineData?.data) {
        return Buffer.from(part.inlineData.data, 'base64');
      }
    }

    throw new Error('Gemini did not return an edited image. Please try a clearer front-facing photo.');
  }
}
