-- seed.sql — Demo data for Space Biology Knowledge Engine
USE `nasa`;

-- Demo users (password: DemoPass123!)
INSERT INTO `users` (`email`, `password_hash`, `name`) VALUES
('astro@demo.test', '$2y$10$g0jvLrG2i0a0rB6mJ4x2Yeb2QmW7b4p6E2j3xE6G6i7p5f8eQe/5u', 'Astro Demo'),
('bio@demo.test', '$2y$10$g0jvLrG2i0a0rB6mJ4x2Yeb2QmW7b4p6E2j3xE6G6i7p5f8eQe/5u', 'Bio Demo');
-- The above hash corresponds to password_hash('DemoPass123!') with default bcrypt cost 10

-- Publications (10 realistic samples)
INSERT INTO `publications` (`title`, `authors`, `year`, `keywords`, `abstract`, `section_results`, `section_conclusion`) VALUES
('Microgravity Effects on Plant Root Growth', 'L. Chen; M. Alvarez', 2017, 'microgravity,plant biology,root growth,ISS',
'We investigate microgravity impacts on Arabidopsis root orientation aboard the ISS.',
'Roots exhibited altered gravitropic responses with changes in auxin distribution.',
'Microgravity modulates auxin-mediated signaling pathways impacting root architecture.'),

('Bone Density Loss in Long-Duration Spaceflight', 'S. Patel; R. Novak', 2019, 'bone density,astronaut health,exercise countermeasures',
'Long-duration missions are associated with bone mineral density reduction despite exercise.',
'DXA scans revealed site-specific loss; resistance exercise partially mitigated decline.',
'Optimized loading protocols and nutrition are needed to preserve skeletal integrity.'),

('Circadian Rhythm Disruption in Space', 'A. Iwasaki; T. Brooks', 2020, 'circadian rhythm,sleep,lighting,ISS',
'Circadian misalignment is prevalent during missions; we evaluated lighting interventions.',
'Dynamic lighting improved sleep efficiency and subjective alertness among crew.',
'Light schedules synchronized to mission timelines reduce circadian disruption.'),

('Yeast Adaptation to Radiation', 'K. Gupta; J. Lee', 2016, 'radiation,yeast,genomics,adaptive response',
'Saccharomyces cerevisiae strains were exposed to simulated cosmic radiation.',
'Transcriptomics showed upregulation of DNA repair pathways and antioxidant defenses.',
'Adaptive transcriptional programs enhance survival under radiation stress.'),

('Immune Function Changes Post-Flight', 'B. Romero; H. Singh', 2018, 'immune system,cytokines,stress markers,post-flight',
'Cytokine profiling before and after missions indicates altered immune readiness.',
'Elevated IL-6 and cortisol correlated with reported fatigue and minor infections.',
'Monitoring and targeted recovery strategies may improve post-flight immunity.'),

('Muscle Atrophy Mechanisms in Microgravity', 'N. Park; E. Johnson', 2021, 'muscle atrophy,proteomics,exercise',
'We explored proteomic signatures of muscle atrophy during unloading conditions.',
'Downregulation of contractile proteins and mitochondrial enzymes was observed.',
'Resistance training combined with amino acid supplementation counteracts atrophy.'),

('Bacterial Biofilms on Spacecraft Surfaces', 'R. Tan; D. O''Brien', 2015, 'biofilms,materials,contamination control',
'Biofilm formation on spacecraft surfaces poses material degradation risks.',
'Surface energy and microtexture influenced biofilm attachment across alloys.',
'Antimicrobial coatings reduce colonization under spacecraft cabin conditions.'),

('Plant-Microbe Interactions in Orbit', 'S. Kim; P. Rossi', 2022, 'plant-microbe,phyllosphere,space agriculture',
'Microbial consortia associated with leaves behave differently in microgravity.',
'Shifts in beneficial taxa affected plant stress tolerance and growth.',
'Engineered consortia may support resilient space crop systems.'),

('Vision Impairment and Intracranial Pressure', 'J. Miller; C. Wang', 2014, 'VIIP,ocular changes,fluid shifts',
'We characterized ocular structural changes related to headward fluid shifts.',
'Optic disc edema and choroidal folds were noted in several astronauts.',
'Countermeasures targeting fluid distribution could mitigate VIIP syndrome.'),

('Radiation Shielding using Hydrogen-Rich Polymers', 'T. Nakamura; F. Silva', 2019, 'radiation shielding,materials,polymers',
'Hydrogen-rich polymers were evaluated for galactic cosmic ray attenuation.',
'Improved shielding effectiveness was achieved with layered composite designs.',
'Lightweight polymers offer mass-efficient options for deep-space habitats.');

-- Ensure minimal permissions user exists
CREATE USER IF NOT EXISTS 'nasa_user'@'%' IDENTIFIED BY 'ChangeMe_StrongPassword123!';
GRANT SELECT, INSERT, UPDATE, DELETE ON `nasa`.* TO 'nasa_user'@'%';
FLUSH PRIVILEGES;


