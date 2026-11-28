import React, { useEffect, useRef, useState } from 'react';

export default function ScrollReveal({
    children,
    variant = 'fade-up',
    delay = 0,
    className = '',
    as: Tag = 'div',
}) {
    const ref = useRef(null);
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const el = ref.current;
        if (!el || typeof IntersectionObserver === 'undefined') {
            setVisible(true);
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        setVisible(true);
                        observer.unobserve(entry.target);
                    }
                }
            },
            { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
        );

        observer.observe(el);
        return () => observer.disconnect();
    }, []);

    return (
        <Tag
            ref={ref}
            data-reveal={variant}
            style={delay ? { transitionDelay: `${delay}ms` } : undefined}
            className={`reveal-item ${visible ? 'reveal-visible' : ''} ${className}`.trim()}
        >
            {children}
        </Tag>
    );
}
