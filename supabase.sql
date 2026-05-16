-- ============================================================
-- Portfolio Database — Supabase / PostgreSQL
-- Paste this in: Supabase Dashboard → SQL Editor → New Query
-- ============================================================

-- ── Categories ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id         SERIAL PRIMARY KEY,
  name       VARCHAR(100)    NOT NULL,
  name_ar    VARCHAR(100)    NOT NULL DEFAULT '',
  sort_order SMALLINT        NOT NULL DEFAULT 0,
  UNIQUE (name)
);

-- ── Projects ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS projects (
  id              SERIAL PRIMARY KEY,
  title           VARCHAR(255)  NOT NULL,
  title_ar        VARCHAR(255)  NOT NULL DEFAULT '',
  description     TEXT          NOT NULL DEFAULT '',
  description_ar  TEXT          NOT NULL DEFAULT '',
  image           VARCHAR(255)  NOT NULL DEFAULT '',
  technologies    VARCHAR(500)  NOT NULL DEFAULT '',
  category        VARCHAR(100)  NOT NULL DEFAULT '',
  client_name     VARCHAR(150)  NOT NULL DEFAULT '',
  client_email    VARCHAR(150)  NOT NULL DEFAULT '',
  client_phone    VARCHAR(50)   NOT NULL DEFAULT '',
  contract_date   DATE                   DEFAULT NULL,
  status          VARCHAR(20)   NOT NULL DEFAULT 'completed',
  is_visible      SMALLINT      NOT NULL DEFAULT 1,
  internal_notes  TEXT                   DEFAULT NULL,
  views           INTEGER       NOT NULL DEFAULT 0,
  demo_link       VARCHAR(500)  NOT NULL DEFAULT '',
  github_link     VARCHAR(500)  NOT NULL DEFAULT '',
  sort_order      SMALLINT      NOT NULL DEFAULT 0,
  project_year    SMALLINT      NOT NULL DEFAULT 2025,
  created_at      TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

-- ── Project Images ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS project_images (
  id          SERIAL PRIMARY KEY,
  project_id  INTEGER       NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
  image_path  VARCHAR(255)  NOT NULL,
  sort_order  SMALLINT      NOT NULL DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_project_images_project ON project_images(project_id);

-- ── Settings (single row) ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS settings (
  id                SMALLINT     PRIMARY KEY DEFAULT 1,
  profile_image     VARCHAR(255) NOT NULL DEFAULT '',
  social_github     VARCHAR(500) NOT NULL DEFAULT '',
  social_linkedin   VARCHAR(500) NOT NULL DEFAULT '',
  social_twitter    VARCHAR(500) NOT NULL DEFAULT '',
  social_facebook   VARCHAR(500) NOT NULL DEFAULT '',
  social_instagram  VARCHAR(500) NOT NULL DEFAULT '',
  social_dribbble   VARCHAR(500) NOT NULL DEFAULT '',
  phone             VARCHAR(50)  NOT NULL DEFAULT '',
  email             VARCHAR(150) NOT NULL DEFAULT '',
  location          VARCHAR(255) NOT NULL DEFAULT '',
  updated_at        TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  CONSTRAINT settings_single_row CHECK (id = 1)
);

-- ── Messages ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS messages (
  id           SERIAL PRIMARY KEY,
  name         VARCHAR(150) NOT NULL,
  email        VARCHAR(150) NOT NULL,
  phone        VARCHAR(50)  NOT NULL DEFAULT '',
  subject      VARCHAR(255) NOT NULL DEFAULT '',
  budget       VARCHAR(100) NOT NULL DEFAULT '',
  message      TEXT         NOT NULL,
  is_read      SMALLINT     NOT NULL DEFAULT 0,
  admin_reply  TEXT                  DEFAULT NULL,
  replied_at   TIMESTAMPTZ           DEFAULT NULL,
  created_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

-- ============================================================
-- Seed Data
-- ============================================================

INSERT INTO categories (name, name_ar, sort_order) VALUES
  ('Web Development', 'تطوير الويب',     1),
  ('UI/UX Design',    'تصميم واجهات',    2),
  ('Mobile Apps',     'تطبيقات الجوال',  3),
  ('Backend & API',   'الواجهة الخلفية', 4)
ON CONFLICT (name) DO NOTHING;

INSERT INTO settings (id) VALUES (1)
ON CONFLICT (id) DO NOTHING;

UPDATE settings SET
  social_github   = 'https://github.com',
  social_linkedin = 'https://linkedin.com',
  social_twitter  = 'https://twitter.com',
  email           = 'hello@example.com',
  location        = 'Algiers, Algeria'
WHERE id = 1;

INSERT INTO projects
  (id, title, title_ar, description, description_ar,
   image, technologies, demo_link, github_link, sort_order, project_year)
VALUES
(1, 'E-Commerce Platform', 'منصة تجارة إلكترونية',
 'A full-featured e-commerce platform with product management, cart, checkout, and order tracking.',
 'منصة تجارة إلكترونية متكاملة تشمل إدارة المنتجات وسلة الشراء وتتبع الطلبات.',
 'https://images.unsplash.com/photo-1661956602116-aa6865609028?w=720&q=80&auto=format',
 'PHP, MySQL, Redis, Stripe API', 'https://example.com', 'https://github.com', 1, 2024),
(2, 'Task Management App', 'تطبيق إدارة المهام',
 'A collaborative task management application with real-time updates and drag-and-drop boards.',
 'تطبيق تعاوني لإدارة المهام مع تحديثات فورية ولوحات السحب والإفلات.',
 'https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=720&q=80&auto=format',
 'Vue.js, Node.js, Socket.io, PostgreSQL', 'https://example.com', 'https://github.com', 2, 2024),
(3, 'Design System', 'نظام تصميم',
 'A comprehensive design system and component library with accessibility-first principles.',
 'نظام تصميم شامل ومكتبة مكوّنات مع مبادئ إمكانية الوصول ودعم الوضع الداكن.',
 'https://images.unsplash.com/photo-1545235617-9465d2a55698?w=720&q=80&auto=format',
 'Figma, Storybook, React, CSS Variables', 'https://example.com', 'https://github.com', 3, 2023),
(4, 'Analytics Dashboard', 'لوحة تحليلات',
 'A real-time analytics dashboard with interactive charts and export capabilities.',
 'لوحة تحليلات فورية مع رسوم بيانية تفاعلية وإمكانية التصدير.',
 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=720&q=80&auto=format',
 'D3.js, Python, FastAPI, ClickHouse', 'https://example.com', 'https://github.com', 4, 2023),
(5, 'Mobile Banking App', 'تطبيق بنك للجوال',
 'A mobile banking application with biometric authentication and instant transfers.',
 'تطبيق بنكي للجوال مع التحقق البيومتري والتحويلات الفورية.',
 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=720&q=80&auto=format',
 'React Native, Node.js, Plaid API, Expo', 'https://example.com', 'https://github.com', 5, 2023),
(6, 'AI Content Generator', 'مولّد محتوى بالذكاء الاصطناعي',
 'An AI-powered content generation tool with tone control and multilingual support.',
 'أداة توليد محتوى بالذكاء الاصطناعي مع دعم متعدد اللغات.',
 'https://images.unsplash.com/photo-1677442135703-1787eea5ce01?w=720&q=80&auto=format',
 'Python, OpenAI API, FastAPI, Next.js', 'https://example.com', 'https://github.com', 6, 2024)
ON CONFLICT (id) DO NOTHING;

-- Reset sequences after manual ID inserts
SELECT setval('projects_id_seq', (SELECT MAX(id) FROM projects));
SELECT setval('categories_id_seq', (SELECT MAX(id) FROM categories));
