<?php require_once __DIR__ . '/partials/header.php'; ?>

<style>
    /* Custom Scoped CSS for the Premium Landing Page */
    .hero-title {
        font-size: 3.8rem;
        font-weight: 800;
        color: var(--accent);
        line-height: 1.15;
        margin-bottom: 24px;
        letter-spacing: -1px;
    }
    
    .hero-gradient {
        background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .hero-subtitle {
        font-size: 1.25rem;
        color: var(--text-muted);
        line-height: 1.7;
        margin-bottom: 36px;
        max-width: 600px;
    }
    
    .glowing-bg-accent {
        position: absolute;
        width: 450px;
        height: 450px;
        background: radial-gradient(circle, rgba(37, 99, 235, 0.08) 0%, rgba(37, 99, 235, 0) 70%);
        border-radius: 50%;
        filter: blur(40px);
        z-index: -1;
        top: -100px;
        right: -100px;
        pointer-events: none;
    }

    .mockup-wrapper {
        position: relative;
        animation: floatAnimation 6s ease-in-out infinite;
    }
    
    @keyframes floatAnimation {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-12px); }
    }

    /* CBET Workflow Visualizer */
    .timeline-container {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 25px;
        margin-top: 40px;
        position: relative;
    }
    
    .workflow-card {
        background: white;
        border-radius: 16px;
        padding: 30px 24px;
        border: 1px solid rgba(0,0,0,0.04);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    .workflow-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary) 0%, #3b82f6 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .workflow-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.03);
        border-color: rgba(37, 99, 235, 0.15);
    }
    
    .workflow-card:hover::before {
        opacity: 1;
    }
    
    .step-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(37, 99, 235, 0.1);
        color: var(--primary);
        font-weight: 700;
        font-size: 0.85rem;
        margin-bottom: 20px;
    }
    
    .workflow-icon {
        width: 48px;
        height: 48px;
        background: #f8fafc;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent);
        margin-bottom: 20px;
        border: 1px solid rgba(0,0,0,0.02);
        transition: all 0.2s ease;
    }
    
    .workflow-card:hover .workflow-icon {
        background: var(--primary);
        color: white;
        transform: scale(1.05);
    }
    
    /* Features Cards */
    .feature-card-premium {
        background: white;
        border-radius: 16px;
        padding: 40px 30px;
        border: 1px solid rgba(0,0,0,0.03);
        box-shadow: var(--shadow-sm);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
    }
    
    .feature-card-premium:hover {
        transform: translateY(-6px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
        border-color: rgba(37, 99, 235, 0.15);
    }
    
    .feature-icon-box {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 24px;
        transition: transform 0.3s ease;
    }
    
    .feature-card-premium:hover .feature-icon-box {
        transform: scale(1.1) rotate(2deg);
    }

    /* CTA Section */
    .cta-banner-premium {
        border-radius: 24px;
        background: linear-gradient(135deg, var(--bg-sidebar) 0%, #0f172a 100%);
        padding: 70px 40px;
        text-align: center;
        color: white;
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
        margin-bottom: 80px;
        border: 1px solid rgba(255,255,255,0.04);
    }
    
    .cta-banner-premium::before {
        content: '';
        position: absolute;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(37, 99, 235, 0.2) 0%, rgba(37, 99, 235, 0) 70%);
        top: -150px;
        left: -100px;
        pointer-events: none;
    }

    @media (max-width: 1024px) {
        .timeline-container {
            grid-template-columns: repeat(2, 1fr);
        }
        .hero-title {
            font-size: 3rem;
        }
    }
    @media (max-width: 768px) {
        .timeline-container {
            grid-template-columns: 1fr;
        }
        .hero-title {
            font-size: 2.5rem;
        }
    }
</style>

<div class="container" style="margin-top: 60px; max-width: 1650px; position: relative;">
    <div class="glowing-bg-accent"></div>
    
    <!-- Hero Section -->
    <div class="grid-main-side" style="align-items: center; gap: 60px; margin-bottom: 100px;">
        <div style="animation: slideIn 0.8s ease-out;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(37, 99, 235, 0.08); color: var(--primary); padding: 8px 16px; border-radius: 99px; font-size: 0.85rem; font-weight: 600; margin-bottom: 24px;">
                <i data-feather="box" style="width: 14px; height: 14px;"></i>
                <span>Enterprise TVET & CBET System</span>
            </div>
            
            <h1 class="hero-title">
                Digital Management of <br>
                <span class="hero-gradient">Competency Portfolios</span>
            </h1>
            
            <p class="hero-subtitle">
                Replace manual paperwork with an elegant, digital Portfolio of Evidence (POE) framework. Securely manage assessment outcomes, internal verification audits, and institutional compliance in real time.
            </p>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <?= component('button', [
                    'href' => APP_URL . '/login', 
                    'label' => 'Access Portal Login', 
                    'class' => 'btn-primary',
                    'attrs' => 'style="padding: 16px 36px; font-size: 1.05rem; font-weight: 600;"'
                ]) ?>
                <a href="#cbet-framework" class="btn btn-outline" style="padding: 16px 36px; font-size: 1.05rem; font-weight: 600;">
                    Explore Framework &darr;
                </a>
            </div>
        </div>

        <!-- Dashboard Mockup Card -->
        <div class="mockup-wrapper">
            <div class="card" style="padding: 0; overflow: hidden; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.12), 0 0 0 1px rgba(0,0,0,0.05); background: white;">
                <!-- Faux Top Window Bar -->
                <div style="background: #f8fafc; height: 44px; display: flex; align-items: center; justify-content: space-between; padding: 0 20px; border-bottom: 1px solid #f1f5f9;">
                    <div style="display: flex; gap: 8px;">
                        <div style="width: 12px; height: 12px; border-radius: 50%; background: #EF4444; opacity: 0.85;"></div>
                        <div style="width: 12px; height: 12px; border-radius: 50%; background: #F59E0B; opacity: 0.85;"></div>
                        <div style="width: 12px; height: 12px; border-radius: 50%; background: #10B981; opacity: 0.85;"></div>
                    </div>
                    <!-- Faux Address Bar -->
                    <div style="width: 280px; height: 26px; background: #e2e8f0; border-radius: 6px; font-size: 0.75rem; color: #64748b; display: flex; align-items: center; justify-content: center; gap: 6px; font-family: var(--font-mono, monospace);">
                        <i data-feather="lock" style="width: 10px; height: 10px; color: #10B981;"></i>
                        <span>cbet-poe.institution.edu/portal</span>
                    </div>
                    <div style="width: 32px;"></div>
                </div>
                
                <!-- Mockup Content Grid -->
                <div style="display: flex; height: 350px;">
                    <!-- Mockup Sidebar -->
                    <div style="width: 80px; background: var(--bg-sidebar); padding: 25px 0; display: flex; flex-direction: column; align-items: center; gap: 24px; border-right: 1px solid rgba(255,255,255,0.03);">
                        <div style="width: 36px; height: 36px; background: rgba(255,255,255,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white;"><i data-feather="grid" style="width: 18px;"></i></div>
                        <div style="width: 20px; height: 4px; background: rgba(255,255,255,0.05); border-radius: 2px;"></div>
                        <div style="color: rgba(255,255,255,0.3);"><i data-feather="book-open" style="width: 18px;"></i></div>
                        <div style="color: rgba(255,255,255,0.3);"><i data-feather="file-text" style="width: 18px;"></i></div>
                        <div style="color: rgba(255,255,255,0.3);"><i data-feather="check-square" style="width: 18px;"></i></div>
                        <div style="color: rgba(255,255,255,0.3); margin-top: auto;"><i data-feather="settings" style="width: 18px;"></i></div>
                    </div>
                    
                    <!-- Mockup Content Pane -->
                    <div style="flex: 1; padding: 30px; display: flex; flex-direction: column; justify-content: space-between;">
                        <!-- Faux Page Header -->
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; margin-bottom: 15px;">
                            <div>
                                <div style="width: 150px; height: 16px; background: #334155; border-radius: 4px; margin-bottom: 6px;"></div>
                                <div style="width: 90px; height: 10px; background: #94a3b8; border-radius: 3px;"></div>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <div style="width: 70px; height: 28px; background: #e2e8f0; border-radius: 6px;"></div>
                                <div style="width: 100px; height: 28px; background: var(--primary); border-radius: 6px;"></div>
                            </div>
                        </div>

                        <!-- Faux Portfolio Detail Row -->
                        <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 12px; padding: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 32px; height: 32px; background: #bfdbfe; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1e40af; font-weight: 700; font-size: 0.8rem;">JK</div>
                                    <div>
                                        <div style="width: 110px; height: 12px; background: #1e293b; border-radius: 3px; margin-bottom: 4px;"></div>
                                        <div style="width: 70px; height: 8px; background: #64748b; border-radius: 2px;"></div>
                                    </div>
                                </div>
                                <div style="width: 80px; height: 20px; background: #d1fae5; border-radius: 99px;"></div>
                            </div>

                            <!-- Faux Auditing Checklist -->
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="width: 14px; height: 14px; border-radius: 3px; background: #10B981; display:flex; align-items:center; justify-content:center; color:white; font-size: 8px;"><i data-feather="check" style="width: 10px; height: 10px;"></i></div>
                                        <div style="width: 140px; height: 10px; background: #475569; border-radius: 2px;"></div>
                                    </div>
                                    <div style="width: 40px; height: 8px; background: #94a3b8; border-radius: 2px;"></div>
                                </div>
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="width: 14px; height: 14px; border-radius: 3px; background: #3b82f6; display:flex; align-items:center; justify-content:center; color:white; font-size: 8px;"><i data-feather="loader" style="width: 10px; height: 10px;"></i></div>
                                        <div style="width: 160px; height: 10px; background: #475569; border-radius: 2px;"></div>
                                    </div>
                                    <div style="width: 50px; height: 8px; background: #3b82f6; border-radius: 2px;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Faux Analytics Bar -->
                        <div style="display: flex; gap: 15px;">
                            <div style="flex: 1; display: flex; align-items: center; gap: 10px; background: #f0fdf4; border: 1px solid #d1fae5; border-radius: 8px; padding: 10px;">
                                <div style="width: 8px; height: 8px; border-radius: 50%; background: #10B981;"></div>
                                <div style="width: 60px; height: 8px; background: #065f46; border-radius: 2px;"></div>
                            </div>
                            <div style="flex: 1; display: flex; align-items: center; gap: 10px; background: #eff6ff; border: 1px solid #dbeafe; border-radius: 8px; padding: 10px;">
                                <div style="width: 8px; height: 8px; border-radius: 50%; background: #3b82f6;"></div>
                                <div style="width: 70px; height: 8px; background: #1e40af; border-radius: 2px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CBET Portfolio Workflow Visualizer -->
    <div id="cbet-framework" style="padding: 50px 0; margin-bottom: 90px;">
        <div style="text-align: center; max-width: 700px; margin: 0 auto 50px;">
            <div style="color: var(--primary); font-weight: 700; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1.5px; margin-bottom: 12px;">Competency-Based Education & Training</div>
            <h2 style="font-size: 2.25rem; font-weight: 800; color: var(--accent); margin-bottom: 15px;">The POE Verification Lifecycle</h2>
            <p class="text-muted" style="font-size: 1.05rem;">A strictly audited, multi-layered quality assurance process validating evidence compliance from upload to transcript release.</p>
        </div>

        <div class="timeline-container">
            <!-- Stage 1 -->
            <div class="workflow-card">
                <div class="step-num">01</div>
                <div class="workflow-icon">
                    <i data-feather="upload-cloud" style="width: 22px; height: 22px;"></i>
                </div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; color: var(--accent);">Evidence Upload</h3>
                <div style="color: var(--primary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; margin-bottom: 12px;">Role: Student</div>
                <p class="text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                    Students compile and upload files, project PDFs, or media links directly mapped to unit competency modules and specific tasks.
                </p>
            </div>

            <!-- Stage 2 -->
            <div class="workflow-card">
                <div class="step-num">02</div>
                <div class="workflow-icon">
                    <i data-feather="edit-3" style="width: 22px; height: 22px;"></i>
                </div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; color: var(--accent);">Trainer Assessment</h3>
                <div style="color: var(--primary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; margin-bottom: 12px;">Role: Trainer / Assessor</div>
                <p class="text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                    Trainers grade submissions against evaluation criteria, designating competencies as Satisfactory (S) or Not Yet Satisfactory (NYS).
                </p>
            </div>

            <!-- Stage 3 -->
            <div class="workflow-card">
                <div class="step-num">03</div>
                <div class="workflow-icon">
                    <i data-feather="check-square" style="width: 22px; height: 22px;"></i>
                </div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; color: var(--accent);">Internal Verification</h3>
                <div style="color: var(--primary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; margin-bottom: 12px;">Role: Internal Verifier</div>
                <p class="text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                    Verifiers audit a sampled percentage of class portfolios to cross-verify grades, check feedback relevance, and guarantee grading consistency.
                </p>
            </div>

            <!-- Stage 4 -->
            <div class="workflow-card">
                <div class="step-num">04</div>
                <div class="workflow-icon">
                    <i data-feather="award" style="width: 22px; height: 22px;"></i>
                </div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; color: var(--accent);">HOD Endorsement</h3>
                <div style="color: var(--primary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; margin-bottom: 12px;">Role: HOD / Admin</div>
                <p class="text-muted" style="font-size: 0.9rem; line-height: 1.6;">
                    Head of Department signs off on verified cohort score sheets, locking completed portfolios for compliance record-keeping.
                </p>
            </div>
        </div>
    </div>

    <!-- Features Overview -->
    <div style="text-align: center; margin-bottom: 50px;">
        <div style="color: var(--primary); font-weight: 700; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1.5px; margin-bottom: 12px;">Platform Advantages</div>
        <h2 style="font-size: 2.25rem; font-weight: 800; color: var(--accent); margin-bottom: 15px;">Why Choose Our Platform?</h2>
        <p class="text-muted" style="font-size: 1.05rem;">Engineered explicitly to support national TVET assessment guidelines and institutional QA requirements.</p>
    </div>

    <div class="grid-3" style="gap: 30px; margin-bottom: 100px;">
        <!-- Feature 1 -->
        <div class="feature-card-premium">
            <div class="feature-icon-box" style="background: rgba(59, 130, 246, 0.08); color: #2563eb;">
                <i data-feather="shield" style="width: 26px; height: 26px;"></i>
            </div>
            <h3 style="margin-bottom: 12px; font-size: 1.3rem; font-weight: 700; color: var(--accent);">Secure Evidence Repository</h3>
            <p class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                Uploaded evidence assets are securely logged and archived. Prevent document misplacement, loss, or unauthorized edits, guaranteeing total data integrity.
            </p>
        </div>

        <!-- Feature 2 -->
        <div class="feature-card-premium">
            <div class="feature-icon-box" style="background: rgba(245, 158, 11, 0.08); color: #d97706;">
                <i data-feather="users" style="width: 26px; height: 26px;"></i>
            </div>
            <h3 style="margin-bottom: 12px; font-size: 1.3rem; font-weight: 700; color: var(--accent);">Role-Based Verification</h3>
            <p class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                Structured, permission-locked access connects Students, Trainers, Internal Verifiers, and Heads of Departments in a seamless, auditable QA process.
            </p>
        </div>

        <!-- Feature 3 -->
        <div class="feature-card-premium">
            <div class="feature-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #059669;">
                <i data-feather="activity" style="width: 26px; height: 26px;"></i>
            </div>
            <h3 style="margin-bottom: 12px; font-size: 1.3rem; font-weight: 700; color: var(--accent);">Real-Time Progress & Analytics</h3>
            <p class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                Instantly monitor enrollment numbers, assessment completion percentages, verification rates, and department bottleneck metrics.
            </p>
        </div>
    </div>

    <!-- Premium Call to Action Banner -->
    <div class="cta-banner-premium">
        <h2 style="color: white; font-size: 2.25rem; font-weight: 800; margin-bottom: 18px; letter-spacing: -0.5px;">Ready to Modernize Your Assessments?</h2>
        <p style="color: #cbd5e1; max-width: 650px; margin: 0 auto 36px; font-size: 1.1rem; line-height: 1.7;">
            <?= htmlspecialchars(isset($systemSettings['about_text']) ? $systemSettings['about_text'] : 'Join the growing list of compliant TVET institutions standardizing digital portfolio systems. Access your account portal today.') ?>
        </p>
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <?= component('button', [
                'href' => APP_URL . '/login', 
                'label' => 'Go to Login Portal', 
                'variant' => 'primary', 
                'attrs' => 'style="background: white; color: var(--bg-sidebar); border: none; font-weight: 700; padding: 14px 32px; font-size: 1rem; box-shadow: 0 4px 10px rgba(0,0,0,0.15);"'
            ]) ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>