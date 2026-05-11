import { Component } from 'react';
import AppButton from './ui/AppButton';

export default class ErrorBoundary extends Component {
  constructor(props) {
    super(props);
    this.state = { hasError: false, error: null };
  }

  static getDerivedStateFromError(error) {
    return { hasError: true, error };
  }

  componentDidCatch(error, errorInfo) {
    console.error('ErrorBoundary caught:', error, errorInfo);
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="error-boundary error-boundary-box">
          <div className="error-boundary-icon">⚠️</div>
          <h2 className="error-boundary-title">حدث خطأ غير متوقع</h2>
          <p className="app-text-muted error-boundary-text">
            {this.state.error?.message || 'يرجى المحاولة مرة أخرى'}
          </p>
          <AppButton
            type="button"
            onClick={() => { this.setState({ hasError: false, error: null }); window.location.reload(); }}
          >
            <i className="fas fa-redo"></i> إعادة تحميل الصفحة
          </AppButton>
        </div>
      );
    }

    return this.props.children;
  }
}



