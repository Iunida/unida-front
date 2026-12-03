-- Programação de dezembro/2026 que estava fixa no código do site (programacao.service.ts).
-- Rodar logo depois do 001, para o site não ficar sem programação na troca.

SET NAMES utf8mb4;

INSERT INTO eventos (inicio, dia_inteiro, titulo_pt, titulo_en, icone, link, lembrar_vespera, criado_em) VALUES
  ('2026-12-05 09:00:00', 1, 'Festa Ágape e Batismo - Santa Branca/SP', 'Agape Feast and Baptism - Santa Branca/SP', 'bi-droplet-fill', NULL, 0, NOW()),
  ('2026-12-13 10:30:00', 0, 'Santa Ceia', 'Holy Communion', 'bi-cup-fill', NULL, 0, NOW()),
  ('2026-12-20 10:30:00', 0, 'Especial de Natal - O REI MAIOR', 'Christmas Special - THE GREATEST KING', 'bi-star-fill', NULL, 0, NOW()),
  ('2026-12-27 10:30:00', 0, 'Culto Conta a Bênção', 'Count the Blessings Service', 'bi-gift-fill', NULL, 0, NOW());
