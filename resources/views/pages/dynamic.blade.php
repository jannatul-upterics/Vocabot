@extends('layouts.app')

@section('title', $pageTitle ?? $page->title ?? 'Vocabot')
@section('description', $metaDescription ?? $page->meta_description ?? '')

@section('styles')
<style>
.dynamic-hero {
    padding: 120px 20px 60px;
    text-align: center;
    position: relative;
    background: radial-gradient(circle at 50% 20%, rgba(124, 58, 237, 0.15), transparent 70%);
}
.dynamic-hero .container {
    max-width: 900px;
    margin: 0 auto;
}
.dynamic-hero h1 {
    font-size: clamp(2.2rem, 5vw, 3.8rem);
    font-weight: 800;
    line-height: 1.15;
    margin-bottom: 20px;
    color: #ffffff;
}
.dynamic-hero .gradient-text {
    background: linear-gradient(135deg, #a855f7, #c084fc, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.dynamic-hero .hero-lead {
    font-size: 1.25rem;
    color: #94a3b8;
    line-height: 1.6;
    margin-bottom: 30px;
}
.dynamic-content-wrapper {
    max-width: 1000px;
    margin: 0 auto 80px;
    padding: 0 20px;
}
.dynamic-card {
    background: rgba(18, 12, 38, 0.7);
    border: 1px solid rgba(139, 92, 246, 0.2);
    border-radius: 20px;
    padding: 40px;
    backdrop-filter: blur(16px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    color: #e2e8f0;
    line-height: 1.8;
}
.dynamic-card h2, .dynamic-card h3 {
    color: #ffffff;
    margin-top: 24px;
    margin-bottom: 12px;
}
.dynamic-sections-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    margin-top: 40px;
}
.section-item-card {
    background: rgba(26, 17, 54, 0.6);
    border: 1px solid rgba(168, 85, 247, 0.25);
    border-radius: 16px;
    padding: 28px;
    transition: transform 0.2s, border-color 0.2s;
}
.section-item-card:hover {
    transform: translateY(-4px);
    border-color: rgba(168, 85, 247, 0.6);
}
.section-item-card h3 {
    color: #ffffff;
    font-size: 1.3rem;
    margin-bottom: 10px;
}
.section-item-card p {
    color: #94a3b8;
    font-size: 0.98rem;
    line-height: 1.6;
}
.dynamic-cta-section {
    text-align: center;
    background: linear-gradient(135deg, rgba(124, 58, 237, 0.15), rgba(7, 3, 19, 0.9));
    border: 1px solid rgba(168, 85, 247, 0.3);
    border-radius: 24px;
    padding: 60px 30px;
    margin: 60px 0;
}
.dynamic-cta-section h2 {
    font-size: 2.2rem;
    color: #ffffff;
    margin-bottom: 16px;
}
.dynamic-cta-section p {
    color: #94a3b8;
    max-width: 600px;
    margin: 0 auto 30px;
    font-size: 1.15rem;
}
.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(135deg, #7c3aed, #a855f7);
    color: #ffffff;
    padding: 14px 32px;
    border-radius: 9999px;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 10px 25px rgba(124, 58, 237, 0.4);
    transition: all 0.2s;
}
.btn-primary:hover {
    box-shadow: 0 12px 30px rgba(124, 58, 237, 0.6);
    transform: translateY(-2px);
    color: #ffffff;
}
</style>
@endsection

@section('content')
<main>
    <!-- Dynamic Hero -->
    <section class="dynamic-hero">
        <div class="container">
            <h1>
                <span class="gradient-text">{{ $page->title ?? $pageTitle }}</span>
            </h1>
            @if(!empty($metaDescription))
                <p class="hero-lead">{{ $metaDescription }}</p>
            @endif
        </div>
    </section>

    <!-- Page Body & Sections -->
    <div class="dynamic-content-wrapper">
        @if(!empty($page->content))
            <div class="dynamic-card">
                {!! nl2br(e($page->content)) !!}
            </div>
        @endif

        @if(!empty($pageSections) && is_array($pageSections))
            @foreach($pageSections as $section)
                @php
                    $sName = $section['section_name'] ?? '';
                    $sType = $section['section_type'] ?? '';
                    $sContent = $section['content'] ?? [];
                    if (is_string($sContent)) {
                        $sContent = json_decode($sContent, true) ?? ['body' => $sContent];
                    }
                @endphp

                @if($sType === 'cta' || $sName === 'cta')
                    <div class="dynamic-cta-section">
                        <h2>{{ $sContent['heading'] ?? $sContent['text'] ?? 'Ready to get started?' }}</h2>
                        <p>{{ $sContent['subheading'] ?? 'Transform your business communications with Vocabot 24/7 AI Voice.' }}</p>
                        <a href="{{ $sContent['button_url'] ?? url('/contact') }}" class="btn-primary">
                            {{ $sContent['button_text'] ?? 'Contact Us' }} <i class="ri-arrow-right-line"></i>
                        </a>
                    </div>
                @elseif($sType === 'features' || $sName === 'features')
                    @if(!empty($sContent['items']) && is_array($sContent['items']))
                        <div class="dynamic-sections-grid">
                            @foreach($sContent['items'] as $item)
                                <div class="section-item-card">
                                    <h3>{{ $item['title'] ?? $item['heading'] ?? 'Feature' }}</h3>
                                    <p>{{ $item['description'] ?? $item['body'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @elseif(!empty($sContent['heading']) || !empty($sContent['body']) || !empty($sContent['subheading']))
                        <div class="dynamic-card" style="margin-top: 30px;">
                            @if(!empty($sContent['heading']))
                                <h2>{{ $sContent['heading'] }}</h2>
                            @endif
                            @if(!empty($sContent['subheading']))
                                <p style="color: #a855f7; font-weight: 600;">{{ $sContent['subheading'] }}</p>
                            @endif
                            @if(!empty($sContent['body']))
                                <p>{{ $sContent['body'] }}</p>
                            @endif
                            @if(!empty($sContent['button_text']) && !empty($sContent['button_url']))
                                <div style="margin-top: 20px;">
                                    <a href="{{ $sContent['button_url'] }}" class="btn-primary">
                                        {{ $sContent['button_text'] }} <i class="ri-arrow-right-line"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                @else
                    @if(!empty($sContent['heading']) || !empty($sContent['body']) || !empty($sContent['subheading']))
                        <div class="dynamic-card" style="margin-top: 30px;">
                            @if(!empty($sContent['heading']))
                                <h2>{{ $sContent['heading'] }}</h2>
                            @endif
                            @if(!empty($sContent['subheading']))
                                <p style="color: #a855f7; font-weight: 600;">{{ $sContent['subheading'] }}</p>
                            @endif
                            @if(!empty($sContent['body']))
                                <p>{{ $sContent['body'] }}</p>
                            @endif
                            @if(!empty($sContent['button_text']) && !empty($sContent['button_url']))
                                <div style="margin-top: 20px;">
                                    <a href="{{ $sContent['button_url'] }}" class="btn-primary">
                                        {{ $sContent['button_text'] }} <i class="ri-arrow-right-line"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            @endforeach
        @endif
    </div>
</main>
@endsection
