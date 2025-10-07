<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About BakeZone';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - BakeZone</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* About Page Specific Styles */
        .about-hero {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('/assets/images/bakery-hero.jpg');
            background-size: cover;
            color: white;
            padding: 5rem 0;
            text-align: center;
        }
        
        .mission-section, .team-section {
            padding: 4rem 0;
            text-align: center;
        }
        
        .mission-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .mission-card {
            background: #fff9f7;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .team-member {
            text-align: center;
        }
        
        .team-member img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <main>
        <section class="about-hero">
            <div class="container">
                <h1>Our Baking Story</h1>
                <p>Established in 2025 with passion and a pinch of love</p>
            </div>
        </section>
        
        <section class="mission-section">
            <div class="container">
                <h2>Our Mission</h2>
                <p class="subtitle">Bringing artisanal quality to every home</p>
                
                <div class="mission-cards">
                    <div class="mission-card">
                        <h3>Quality Ingredients</h3>
                        <p>We source only the finest organic flour, free-range eggs, and European butter for our creations.</p>
                    </div>
                    
                    <div class="mission-card">
                        <h3>Traditional Techniques</h3>
                        <p>Our bakers use time-honored methods passed down through generations.</p>
                    </div>
                    
                    <div class="mission-card">
                        <h3>Community Focus</h3>
                        <p>We support local farmers and donate unsold goods to food banks daily.</p>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="team-section">
            <div class="container">
                <h2>Meet Our Bakers</h2>
                <p class="subtitle">The talented hands behind your favorites</p>
                
                <div class="team-grid">
                    <div class="team-member">
                        <h3>Manjunath</h3>
                        <p>Head Baker</p>
                        <p>20 years of baking experience</p>
                    </div>
                    
                    <div class="team-member">
                        <h3>John</h3>
                        <p>Pastry Chef</p>
                        <p>Specializes in French desserts</p>
                    </div>
                    
                    <div class="team-member">
                        <h3>Ananya</h3>
                        <p>Bread Specialist</p>
                        <p>Master of sourdough techniques</p>
                    </div>
                </div>
            </div>
        </section>
        
        <!--<section class="bakery-facts">
            <div class="container">
                <h2>BakeZone By The Numbers</h2>
                <div class="facts-grid">
                    <div class="fact-item">
                        <span class="fact-number">300+</span>
                        <span class="fact-label">Happy Customers Daily</span>
                    </div>
                    <div class="fact-item">
                        <span class="fact-number">50+</span>
                        <span class="fact-label">Artisanal Products</span>
                    </div>
                    <div class="fact-item">
                        <span class="fact-number">8</span>
                        <span class="fact-label">Awards Won</span>
                    </div>
                </div>
            </div>
        </section>-->
    </main>
    
    <?php include __DIR__ . '/includes/footer.php'; ?>
    
    <script>
        // Simple animation for fact numbers
        document.addEventListener('DOMContentLoaded', function() {
            const facts = document.querySelectorAll('.fact-number');
            facts.forEach(fact => {
                fact.style.opacity = '0';
                setTimeout(() => {
                    fact.style.transition = 'opacity 1s ease';
                    fact.style.opacity = '1';
                }, 300);
            });
        });
    </script>
</body>
</html>