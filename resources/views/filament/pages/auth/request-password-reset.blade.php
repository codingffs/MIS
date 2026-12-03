<div>
    <div style="text-align: center; margin-bottom: 20px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #0b2e66; letter-spacing: -0.02em;">
            Forgot Password?
        </h1>
        <p style="margin-top: 4px; font-size: 13.5px; color: #475569;">
            Enter your email address to receive a password reset link
        </p>

        <div style="margin-top: 16px; display: flex; align-items: center; gap: 10px;">
            <div style="flex: 1; height: 1px; background: #e2e8f0;"></div>
            <span style="width: 8px; height: 8px; border-radius: 9999px; background: #16a34a; display: inline-block;"></span>
            <div style="flex: 1; height: 1px; background: #e2e8f0;"></div>
        </div>
    </div>

    {{ $this->content }}

    <div style="margin-top: 18px; text-align: center;">
        <a href="{{ filament()->getLoginUrl() }}" style="font-size: 13px; font-weight: 600; color: #0b3b75; text-decoration: none;">
            &larr; Back to Sign In
        </a>
    </div>
</div>
