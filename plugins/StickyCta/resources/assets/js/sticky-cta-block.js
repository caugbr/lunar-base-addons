/**
 * Plugin Sticky CTA para o Lunar Base Editor
 */
(function () {
    'use strict';

    if (!window.LunarEditor) return;

    const { Node, mergeAttributes, VueNodeViewRenderer, NodeViewWrapper, Vue } = window.LunarEditor;
    const { h } = Vue;

    const iconSticky = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 15h18"/><path d="M15 18h2"/></svg>';
    const iconTrash = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
    const iconLink = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';

    const StickyCtaComponent = {
        props: ['node', 'updateAttributes', 'deleteNode'],
        setup(props) {
            const updateField = (field) => (e) => {
                props.updateAttributes({ [field]: e.target.value });
            };

            const toggleNewTab = (e) => {
                props.updateAttributes({ openInNewTab: e.target.checked });
            };

            return () => {
                const attrs = props.node.attrs;

                return h(NodeViewWrapper, { class: 'lunar-sticky-cta-editor-wrapper' }, [
                    h('div', { class: 'lunar-sticky-cta-admin-box', contenteditable: 'false' }, [

                        // Barra Superior Admin
                        h('div', { class: 'lunar-sticky-cta-admin-bar' }, [
                            h('span', { class: 'lunar-sticky-cta-admin-label' }, [
                                h('span', { innerHTML: iconSticky }),
                                h('span', 'BARRA FIXA NO RODAPÉ (CTA)')
                            ]),
                            h('button', {
                                type: 'button',
                                class: 'lunar-sticky-cta-delete-btn',
                                onClick: () => props.deleteNode(),
                                title: 'Remover Bloco'
                            }, [h('span', { innerHTML: iconTrash })])
                        ]),

                        // // Preview centralizado
                        // h('div', { class: 'lunar-sticky-cta-preview' }, [
                        //     h('input', {
                        //         type: 'text',
                        //         class: 'lunar-sticky-cta-input-text',
                        //         value: attrs.ctaText || '',
                        //         onInput: updateField('ctaText'),
                        //         placeholder: 'Texto opcional à esquerda...'
                        //     }),
                        //     h('div', { class: 'lunar-sticky-cta-btn-mock' }, [
                        //         h('input', {
                        //             type: 'text',
                        //             class: 'lunar-sticky-cta-input-btn',
                        //             value: attrs.buttonText || '',
                        //             onInput: updateField('buttonText'),
                        //             placeholder: 'Texto do botão'
                        //         })
                        //     ])
                        // ]),
                        // Preview: flex com 2 divs estruturais (texto | botão)
                        h('div', { class: 'lunar-sticky-cta-preview' }, [
                            h('div', { class: 'lunar-sticky-cta-text-wrap' }, [
                                h('input', {
                                    type: 'text',
                                    class: 'lunar-sticky-cta-input-text',
                                    value: attrs.ctaText || '',
                                    onInput: updateField('ctaText'),
                                    placeholder: 'Texto opcional à esquerda...'
                                })
                            ]),
                            h('div', { class: 'lunar-sticky-cta-btn-wrap' }, [
                                h('input', {
                                    type: 'text',
                                    class: 'lunar-sticky-cta-input-btn',
                                    value: attrs.buttonText || '',
                                    onInput: updateField('buttonText'),
                                    placeholder: 'Texto do botão'
                                })
                            ])
                        ]),

                        // Configurações do Link
                        h('div', { class: 'lunar-sticky-cta-link-row' }, [
                            h('div', { class: 'lunar-sticky-cta-url-group' }, [
                                h('span', { class: 'url-icon', innerHTML: iconLink }),
                                h('input', {
                                    type: 'text',
                                    class: 'lunar-sticky-cta-input-url',
                                    value: attrs.buttonUrl || '',
                                    onInput: updateField('buttonUrl'),
                                    placeholder: 'https://exemplo.com/acao ou #contato'
                                })
                            ]),
                            h('label', { class: 'lunar-sticky-cta-checkbox' }, [
                                h('input', {
                                    type: 'checkbox',
                                    checked: !!attrs.openInNewTab,
                                    onChange: toggleNewTab
                                }),
                                h('span', 'Abrir em nova aba')
                            ])
                        ])

                    ])
                ]);
            };
        }
    };

    const StickyCtaExtension = Node.create({
        name: 'stickyCta',
        group: 'block',
        atom: true,
        draggable: true,

        addAttributes() {
            return {
                ctaText: { default: '' },
                buttonText: { default: 'Saiba mais' },
                buttonUrl: { default: '#' },
                openInNewTab: { default: false }
            };
        },

        parseHTML() {
            return [{
                tag: 'div[data-type="sticky-cta"]',
                getAttrs: (element) => ({
                    ctaText: element.getAttribute('data-cta-text') || '',
                    buttonText: element.getAttribute('data-btn-text') || 'Saiba mais',
                    buttonUrl: element.getAttribute('data-btn-url') || '#',
                    openInNewTab: element.getAttribute('data-new-tab') === 'true'
                })
            }];
        },

        renderHTML({ node, HTMLAttributes }) {
            const { ctaText, buttonText, buttonUrl, openInNewTab } = node.attrs;
            const cleanText = (ctaText || '').trim();
            const hasText = cleanText.length > 0;
            const safeUrl = (buttonUrl || '').trim() || '#';

            const linkAttrs = {
                href: safeUrl,
                class: 'lunar-sticky-cta-btn'
            };

            if (openInNewTab) {
                linkAttrs.target = '_blank';
                linkAttrs.rel = 'noopener noreferrer';
            }

            const innerChildren = [];
            if (hasText) {
                innerChildren.push(['span', { class: 'lunar-sticky-cta-text' }, cleanText]);
            }
            innerChildren.push(['a', linkAttrs, (buttonText || '').trim() || 'Saiba mais']);

            return [
                'div',
                mergeAttributes(HTMLAttributes, {
                    class: 'lunar-sticky-cta-bar',
                    'data-type': 'sticky-cta',
                    'data-cta-text': cleanText,
                    'data-btn-text': buttonText || 'Saiba mais',
                    'data-btn-url': safeUrl,
                    'data-new-tab': openInNewTab ? 'true' : 'false'
                }),
                ['div', { class: 'lunar-sticky-cta-inner' }, ...innerChildren]
            ];
        },

        addNodeView() {
            return VueNodeViewRenderer(StickyCtaComponent);
        }
    });

    window.LunarEditor.registerBlock({
        name: 'stickyCta',
        category: 'Estrutura & Layout',
        title: 'Barra Fixa (CTA)',
        description: 'Barra fixa no rodapé com efeito vidro e botão CTA',
        icon: iconSticky,
        extension: StickyCtaExtension,
        action: (editor) => {
            editor.chain().focus().insertContent({
                type: 'stickyCta',
                attrs: {
                    ctaText: '',
                    buttonText: 'Saiba mais',
                    buttonUrl: '#',
                    openInNewTab: false
                }
            }).run();
        }
    });
})();
